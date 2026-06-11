-- ============================================================
-- SiPinjam Desa — Database Lengkap (All-in-One)
-- Versi: Final (alat + keranjang + log_login)
-- Dibuat: 01 March 2026 22:53
-- ============================================================
-- CARA IMPORT:
-- 1. Buka phpMyAdmin → pilih database → tab SQL
-- 2. Hapus isi database lama jika ada (DROP DATABASE lalu CREATE)
-- 3. Import / paste seluruh isi file ini
-- 4. Klik Go
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- ============================================================
-- DATABASE
-- ============================================================
CREATE DATABASE IF NOT EXISTS `db_alat_desa_abl`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `db_alat_desa_abl`;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- STORED PROCEDURES & FUNCTIONS (dari database utama)
-- ============================================================

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_bayar_denda` (IN `p_id_denda` INT, IN `p_id_petugas` INT, IN `p_jumlah_bayar` DECIMAL(12,2), IN `p_metode` VARCHAR(10), IN `p_bukti` TEXT)   BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_total DECIMAL(12,2);
    DECLARE v_id_user INT;
    DECLARE v_user_status VARCHAR(10);
    DECLARE v_blokir DATE;
    DECLARE v_sisa INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

      SELECT d.status, d.jumlah_denda, p.id_user
      INTO v_status, v_total, v_id_user
      FROM denda d
      JOIN detail_peminjaman dp ON d.id_detail=dp.id_detail
      JOIN peminjaman p ON dp.id_peminjaman=p.id_peminjaman
      WHERE d.id_denda=p_id_denda
      FOR UPDATE;

      IF v_status IS NULL THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Denda tidak ditemukan';
      END IF;

      IF v_status='LUNAS' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Denda sudah lunas';
      END IF;

      IF p_jumlah_bayar < v_total THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Jumlah bayar kurang dari total denda';
      END IF;

      INSERT INTO pembayaran_denda (id_denda, jumlah_bayar, metode, bukti)
      VALUES (p_id_denda, p_jumlah_bayar, UPPER(p_metode), p_bukti);

      UPDATE denda
      SET status='LUNAS', tanggal_lunas=CURDATE()
      WHERE id_denda=p_id_denda;

      INSERT INTO log_denda (id_denda, id_user, id_petugas, aksi, jumlah, keterangan)
      VALUES (p_id_denda, v_id_user, p_id_petugas, 'DENDA_LUNAS', p_jumlah_bayar, CONCAT('Denda dibayar via ', UPPER(p_metode), ' dan dinyatakan LUNAS.'));

      SELECT status, blokir_sampai INTO v_user_status, v_blokir
      FROM users
      WHERE id_user=v_id_user
      FOR UPDATE;

      SET v_sisa = fn_sisa_denda_user(v_id_user);

      IF v_user_status='BLOKIR' AND v_sisa=0 THEN
          UPDATE users SET status='AKTIF', blokir_sampai=NULL WHERE id_user=v_id_user;
      END IF;

    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_booking_convert_to_peminjaman` (IN `p_id_booking` INT, IN `p_id_petugas` INT, OUT `p_id_peminjaman` INT)   BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_id_user INT;
    DECLARE v_waktu_selesai DATETIME;
    DECLARE v_tipe_durasi VARCHAR(10);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET p_id_peminjaman = NULL;

    START TRANSACTION;

      SELECT status, id_user, waktu_selesai, tipe_durasi
      INTO v_status, v_id_user, v_waktu_selesai, v_tipe_durasi
      FROM booking
      WHERE id_booking=p_id_booking
      FOR UPDATE;

      IF v_status IS NULL THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Booking tidak ditemukan';
      END IF;

      IF v_status <> 'DISETUJUI' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Booking belum disetujui';
      END IF;

      IF EXISTS (SELECT 1 FROM peminjaman WHERE id_booking=p_id_booking LIMIT 1) THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Booking sudah dikonversi ke peminjaman';
      END IF;

      INSERT INTO peminjaman
          (id_user, id_booking, waktu_pinjam, waktu_kembali_rencana, status, disetujui_oleh, tipe_durasi)
      VALUES
          (v_id_user, p_id_booking, NOW(), v_waktu_selesai, 'DIPINJAM', p_id_petugas, v_tipe_durasi);

      SET p_id_peminjaman = LAST_INSERT_ID();

      INSERT INTO detail_peminjaman (id_peminjaman, id_alat, jumlah, status_alat, status_pengembalian)
      SELECT p_id_peminjaman, db.id_alat, db.jumlah, 'NORMAL', 'BELUM'
      FROM detail_booking db
      WHERE db.id_booking=p_id_booking;

      UPDATE alat b
      JOIN detail_booking db ON db.id_alat=b.id_alat
      SET b.status='dipinjam'
      WHERE db.id_booking=p_id_booking;

      UPDATE booking
      SET status='SELESAI'
      WHERE id_booking=p_id_booking;

      INSERT INTO log_booking (id_booking, aksi, dilakukan_oleh, catatan)
      VALUES (p_id_booking, 'SETUJUI', p_id_petugas, CONCAT('Dikonversi ke peminjaman #', p_id_peminjaman));

      INSERT INTO log_peminjaman (id_peminjaman, aksi, dilakukan_oleh, catatan)
      VALUES (p_id_peminjaman, 'AMBIL', p_id_petugas, CONCAT('Alat diserahkan dari booking #', p_id_booking));

    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_booking_setujui` (IN `p_id_booking` INT, IN `p_id_petugas` INT)   BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_cnt_not_available INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

      SELECT status INTO v_status
      FROM booking
      WHERE id_booking=p_id_booking
      FOR UPDATE;

      IF v_status IS NULL THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Booking tidak ditemukan';
      END IF;

      IF v_status <> 'PENDING' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Booking sudah diproses';
      END IF;

      SELECT COUNT(*) INTO v_cnt_not_available
      FROM detail_booking db
      JOIN alat b ON db.id_alat=b.id_alat
      WHERE db.id_booking=p_id_booking
        AND b.status <> 'tersedia'
      FOR UPDATE;

      IF v_cnt_not_available > 0 THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Ada alat yang tidak tersedia';
      END IF;

      UPDATE alat b
      JOIN detail_booking db ON db.id_alat=b.id_alat
      SET b.status='dibooking'
      WHERE db.id_booking=p_id_booking;

      UPDATE booking
      SET status='DISETUJUI', disetujui_oleh=p_id_petugas
      WHERE id_booking=p_id_booking;

      INSERT INTO log_booking (id_booking, aksi, dilakukan_oleh, catatan)
      VALUES (p_id_booking, 'SETUJUI', p_id_petugas, 'Booking disetujui petugas');

    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_booking_tolak` (IN `p_id_booking` INT, IN `p_id_petugas` INT, IN `p_alasan` TEXT)   BEGIN
    DECLARE v_status VARCHAR(20);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

      SELECT status INTO v_status
      FROM booking
      WHERE id_booking=p_id_booking
      FOR UPDATE;

      IF v_status IS NULL THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Booking tidak ditemukan';
      END IF;

      IF v_status <> 'PENDING' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Booking sudah diproses';
      END IF;

      UPDATE booking
      SET status='DITOLAK', disetujui_oleh=p_id_petugas, alasan_tolak=p_alasan
      WHERE id_booking=p_id_booking;

      INSERT INTO log_booking (id_booking, aksi, dilakukan_oleh, catatan)
      VALUES (p_id_booking, 'TOLAK', p_id_petugas, CONCAT('Booking ditolak oleh petugas. ', IFNULL(p_alasan,'')));

    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_peminjaman_serah_alat` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT)   BEGIN
    DECLARE v_status VARCHAR(40);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

      SELECT status INTO v_status
      FROM peminjaman
      WHERE id_peminjaman=p_id_peminjaman
      FOR UPDATE;

      IF v_status IS NULL THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Peminjaman tidak ditemukan';
      END IF;

      IF v_status <> 'DISETUJUI' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Status peminjaman harus DISETUJUI';
      END IF;

      UPDATE peminjaman
      SET status='DIPINJAM'
      WHERE id_peminjaman=p_id_peminjaman;

      UPDATE alat b
      JOIN detail_peminjaman dp ON dp.id_alat=b.id_alat
      SET b.status='dipinjam'
      WHERE dp.id_peminjaman=p_id_peminjaman;

      INSERT INTO log_peminjaman (id_peminjaman, aksi, dilakukan_oleh, catatan)
      VALUES (p_id_peminjaman, 'DIPINJAM', p_id_petugas, 'Alat diserahkan oleh petugas');

    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_peminjaman_setujui` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT)   BEGIN
    DECLARE v_status VARCHAR(40);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

      SELECT status INTO v_status
      FROM peminjaman
      WHERE id_peminjaman=p_id_peminjaman
      FOR UPDATE;

      IF v_status IS NULL THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Peminjaman tidak ditemukan';
      END IF;

      IF v_status <> 'PENDING' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Peminjaman sudah diproses';
      END IF;

      UPDATE peminjaman
      SET status='DISETUJUI', disetujui_oleh=p_id_petugas
      WHERE id_peminjaman=p_id_peminjaman;

      INSERT INTO log_peminjaman (id_peminjaman, aksi, dilakukan_oleh, catatan)
      VALUES (p_id_peminjaman, 'SETUJUI', p_id_petugas, 'Disetujui oleh petugas');

    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_peminjaman_tolak` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT)   BEGIN
    DECLARE v_status VARCHAR(40);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

      SELECT status INTO v_status
      FROM peminjaman
      WHERE id_peminjaman=p_id_peminjaman
      FOR UPDATE;

      IF v_status IS NULL THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Peminjaman tidak ditemukan';
      END IF;

      IF v_status <> 'PENDING' THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Peminjaman sudah diproses';
      END IF;

      UPDATE peminjaman
      SET status='DITOLAK', disetujui_oleh=p_id_petugas
      WHERE id_peminjaman=p_id_peminjaman;

      INSERT INTO log_peminjaman (id_peminjaman, aksi, dilakukan_oleh, catatan)
      VALUES (p_id_peminjaman, 'TOLAK', p_id_petugas, 'Ditolak oleh petugas');

    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_pengembalian_alat` (IN `p_id_detail` INT, IN `p_kondisi` VARCHAR(20))   BEGIN
    DECLARE v_id_alat INT;
    DECLARE v_id_peminjaman INT;

    START TRANSACTION;

    -- Ambil data relasi
    SELECT id_alat, id_peminjaman
    INTO v_id_alat, v_id_peminjaman
    FROM detail_peminjaman
    WHERE id_detail = p_id_detail;

    -- Update detail peminjaman
    UPDATE detail_peminjaman
    SET kondisi_kembali = p_kondisi,
        tanggal_kembali = NOW()
    WHERE id_detail = p_id_detail;

    -- Logika kondisi alat
    IF p_kondisi = 'NORMAL' THEN
        UPDATE alat
        SET status_alat = 'TERSEDIA',
            kondisi = 'BAIK'
        WHERE id_alat = v_id_alat;

    ELSEIF p_kondisi = 'RUSAK' THEN
        UPDATE alat
        SET status_alat = 'TERSEDIA',
            kondisi = 'RUSAK'
        WHERE id_alat = v_id_alat;

    ELSEIF p_kondisi = 'HILANG' THEN
        UPDATE alat
        SET status_alat = 'HILANG',
            kondisi = 'HILANG'
        WHERE id_alat = v_id_alat;
    END IF;

    -- Update status peminjaman
    UPDATE peminjaman
    SET status = 'SELESAI'
    WHERE id_peminjaman = v_id_peminjaman;

    COMMIT;

END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_pengembalian_finalize` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT)   BEGIN
    DECLARE v_cnt INT DEFAULT 0;
    DECLARE v_rencana DATETIME;
    DECLARE v_kembali_asli DATETIME;
    DECLARE v_late_min INT DEFAULT 0;
    DECLARE v_late_hour INT DEFAULT 0;
    DECLARE v_id_detail INT DEFAULT NULL;
    DECLARE v_exist INT DEFAULT 0;
    DECLARE v_id_user INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

      SELECT COUNT(*) INTO v_cnt
      FROM detail_peminjaman
      WHERE id_peminjaman = p_id_peminjaman
        AND status_pengembalian = 'DIAJUKAN'
      FOR UPDATE;

      IF v_cnt = 0 THEN
          -- Ambil data waktu dan user
          SELECT waktu_kembali_rencana, waktu_kembali_asli, id_user
          INTO v_rencana, v_kembali_asli, v_id_user
          FROM peminjaman
          WHERE id_peminjaman = p_id_peminjaman
          FOR UPDATE;

          -- Finalize status peminjaman
          UPDATE peminjaman
          SET status = 'SELESAI'
          WHERE id_peminjaman = p_id_peminjaman;

          INSERT INTO log_peminjaman (id_peminjaman, aksi, dilakukan_oleh, catatan)
          VALUES (p_id_peminjaman, 'SELESAI', p_id_petugas, 'Pengembalian dikonfirmasi petugas');

          -- Hitung keterlambatan dari waktu_kembali_asli (waktu user mengajukan kembali)
          -- bukan NOW() agar user tidak kena denda waktu tunggu petugas
          SET v_late_min = TIMESTAMPDIFF(MINUTE, v_rencana, v_kembali_asli);

          IF v_late_min > 0 THEN
              SET v_late_hour = CEIL(v_late_min / 60);

              SELECT MIN(id_detail) INTO v_id_detail
              FROM detail_peminjaman
              WHERE id_peminjaman = p_id_peminjaman;

              SELECT COUNT(*) INTO v_exist
              FROM denda d
              JOIN detail_peminjaman dp ON d.id_detail = dp.id_detail
              WHERE dp.id_peminjaman = p_id_peminjaman AND d.jenis = 'TERLAMBAT'
              FOR UPDATE;

              IF v_exist = 0 AND v_id_detail IS NOT NULL THEN
                  INSERT INTO denda (id_detail, jenis, opsi_penyelesaian, jumlah_denda, status)
                  VALUES (v_id_detail, 'TERLAMBAT', 'BAYAR_100', v_late_hour * 5000, 'BELUM_LUNAS');

                  INSERT INTO log_denda (id_denda, id_user, id_petugas, aksi, jumlah, keterangan)
                  VALUES (
                      LAST_INSERT_ID(), v_id_user, p_id_petugas, 'DENDA_DIBUAT',
                      v_late_hour * 5000,
                      CONCAT('Denda keterlambatan ', v_late_hour, ' jam (Rp 5.000/jam).')
                  );
              END IF;
          END IF;

      END IF;

    COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_pengembalian_konfirmasi_detail` (IN `p_id_detail` INT, IN `p_status_alat` VARCHAR(10), IN `p_catatan` TEXT, IN `p_id_petugas` INT)   BEGIN
    DECLARE v_id_alat INT;
    DECLARE v_harga DECIMAL(12,2);
    DECLARE v_id_user INT;
    DECLARE v_denda DECIMAL(12,2);
    DECLARE v_days INT;
    DECLARE v_id_denda INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

      SELECT dp.id_alat, br.harga_alat, p.id_user
      INTO v_id_alat, v_harga, v_id_user
      FROM detail_peminjaman dp
      JOIN alat br ON dp.id_alat = br.id_alat
      JOIN peminjaman p ON dp.id_peminjaman = p.id_peminjaman
      WHERE dp.id_detail = p_id_detail
      FOR UPDATE;

      IF v_id_alat IS NULL THEN
          SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Detail peminjaman tidak ditemukan';
      END IF;

      -- Update kondisi dan status pengembalian di detail_peminjaman
      UPDATE detail_peminjaman
      SET status_alat = UPPER(p_status_alat),
          catatan_alat = p_catatan,
          status_pengembalian = 'DISETUJUI'
      WHERE id_detail = p_id_detail;

      -- ✅ FIX: Update status alat sesuai kondisi yang dipilih
      IF UPPER(p_status_alat) = 'NORMAL' THEN
UPDATE alat SET status = 'tersedia', kondisi = 'BAIK' WHERE id_alat = v_id_alat;

      ELSEIF UPPER(p_status_alat) = 'RUSAK' THEN
          -- ✅ FIX: Status alat jadi 'rusak', bukan tetap 'dipinjam'
          
    UPDATE alat SET status = 'rusak', kondisi = 'RUSAK' WHERE id_alat = v_id_alat;

          SET v_denda = fn_denda_rusak(v_harga);
          INSERT INTO denda (id_detail, jenis, opsi_penyelesaian, jumlah_denda, status)
          VALUES (p_id_detail, 'RUSAK', 'BAYAR_20', v_denda, 'BELUM_LUNAS');
          SET v_id_denda = LAST_INSERT_ID();

          INSERT INTO log_denda (id_denda, id_user, id_petugas, aksi, jumlah, keterangan)
          VALUES (v_id_denda, v_id_user, p_id_petugas, 'DENDA_DIBUAT', v_denda, 'Denda 20% karena alat rusak');

          SET v_days = fn_blokir_hari('RUSAK');
          UPDATE users
          SET status = 'BLOKIR', blokir_sampai = DATE_ADD(CURDATE(), INTERVAL v_days DAY)
          WHERE id_user = v_id_user;

      ELSEIF UPPER(p_status_alat) = 'HILANG' THEN
          -- ✅ FIX: Status alat jadi 'hilang', bukan tetap 'dipinjam'
          UPDATE alat SET status = 'hilang' WHERE id_alat = v_id_alat;

          SET v_denda = fn_denda_hilang(v_harga);
          INSERT INTO denda (id_detail, jenis, opsi_penyelesaian, jumlah_denda, status)
          VALUES (p_id_detail, 'HILANG', 'BAYAR_100', v_denda, 'BELUM_LUNAS');
          SET v_id_denda = LAST_INSERT_ID();

          INSERT INTO log_denda (id_denda, id_user, id_petugas, aksi, jumlah, keterangan)
          VALUES (v_id_denda, v_id_user, p_id_petugas, 'DENDA_DIBUAT', v_denda, 'Denda 100% karena alat hilang');

          SET v_days = fn_blokir_hari('HILANG');
          UPDATE users
          SET status = 'BLOKIR', blokir_sampai = DATE_ADD(CURDATE(), INTERVAL v_days DAY)
          WHERE id_user = v_id_user;

      END IF;

    COMMIT;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_blokir_hari` (`p_status_alat` VARCHAR(10)) RETURNS INT DETERMINISTIC RETURN (CASE UPPER(p_status_alat)
    WHEN 'RUSAK' THEN 7
    WHEN 'HILANG' THEN 30
    ELSE 0
END)$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_denda_hilang` (`p_harga` DECIMAL(12,2)) RETURNS DECIMAL(12,2) DETERMINISTIC RETURN ROUND(p_harga, 2)$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_denda_rusak` (`p_harga` DECIMAL(12,2)) RETURNS DECIMAL(12,2) DETERMINISTIC RETURN ROUND(p_harga * 0.20, 2)$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_is_user_aktif` (`p_id_user` INT) RETURNS TINYINT READS SQL DATA BEGIN
    DECLARE v_status VARCHAR(10);
    DECLARE v_blokir DATE;
    DECLARE v_today DATE;
    DECLARE v_sisa INT;

    SET v_today = CURDATE();

    SELECT status, blokir_sampai
    INTO v_status, v_blokir
    FROM users
    WHERE id_user=p_id_user;

    IF v_status IS NULL THEN
        RETURN 0;
    END IF;

    IF v_status <> 'BLOKIR' THEN
        RETURN 1;
    END IF;

    SET v_sisa = fn_sisa_denda_user(p_id_user);

    IF v_sisa > 0 THEN
        RETURN 0;
    END IF;

    RETURN 1;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_sisa_denda_user` (`p_id_user` INT) RETURNS INT READS SQL DATA BEGIN
    DECLARE v_cnt INT DEFAULT 0;
    SELECT COUNT(*) INTO v_cnt
    FROM denda d
    WHERE d.status='BELUM_LUNAS'
      AND EXISTS (
        SELECT 1
        FROM detail_peminjaman dp
        JOIN peminjaman p ON dp.id_peminjaman=p.id_peminjaman
        WHERE dp.id_detail=d.id_detail
          AND p.id_user=p_id_user
      );
    RETURN v_cnt;
END$$

DELIMITER ;

-- --------------------------------------------------------

-- ============================================================
-- TABEL UTAMA
-- ============================================================


--
-- Table structure for table `alat`
--

CREATE TABLE `alat` (
  `id_alat` int NOT NULL,
  `id_katagori` int NOT NULL,
  `nama_alat` varchar(100) NOT NULL,
  `harga_alat` decimal(12,2) NOT NULL,
  `kondisi` enum('BAIK','RUSAK') DEFAULT 'BAIK',
  `status` enum('tersedia','dipinjam','dibooking','hilang','rusak') NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `alat`
--

INSERT INTO `alat` (`id_alat`, `id_katagori`, `nama_alat`, `harga_alat`, `kondisi`, `status`, `created_at`) VALUES
(153, 5, 'gergasi mesin', '500000.00', 'RUSAK', 'rusak', '2026-02-24 04:35:30'),
(154, 5, 'gergasi mesin', '500000.00', 'BAIK', 'dipinjam', '2026-02-24 04:35:30'),
(155, 5, 'gergasi mesin', '500000.00', 'BAIK', 'tersedia', '2026-02-24 04:35:30'),
(156, 4, 'kursi', '80000.00', 'RUSAK', 'rusak', '2026-02-24 04:36:13'),
(157, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(158, 4, 'kursi', '80000.00', 'BAIK', 'rusak', '2026-02-24 04:36:13'),
(159, 4, 'kursi', '80000.00', 'BAIK', 'hilang', '2026-02-24 04:36:13'),
(160, 4, 'kursi', '80000.00', 'BAIK', 'hilang', '2026-02-24 04:36:13'),
(161, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(162, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(163, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(164, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(165, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(166, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(167, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(168, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(169, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(170, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(171, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(172, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(173, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(174, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(175, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(176, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(177, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(178, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(179, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(180, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(181, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(182, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(183, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(184, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13'),
(185, 4, 'kursi', '80000.00', 'BAIK', 'tersedia', '2026-02-24 04:36:13');

-- --------------------------------------------------------

--
-- Table structure for table `booking`
--

CREATE TABLE `booking` (
  `id_booking` int NOT NULL,
  `id_user` int NOT NULL,
  `tanggal_booking` date NOT NULL,
  `waktu_mulai` datetime NOT NULL,
  `waktu_selesai` datetime NOT NULL,
  `status` enum('PENDING','DISETUJUI','DITOLAK','DIBATALKAN','EXPIRED','SELESAI') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'PENDING',
  `disetujui_oleh` int DEFAULT NULL,
  `alasan_tolak` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `tipe_durasi` enum('HARI','JAM') NOT NULL DEFAULT 'HARI'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking`
--


-- --------------------------------------------------------

--
-- Table structure for table `denda`
--

CREATE TABLE `denda` (
  `id_denda` int NOT NULL,
  `id_detail` int NOT NULL,
  `jenis` enum('RUSAK','HILANG','TERLAMBAT') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `opsi_penyelesaian` enum('BAYAR_100','BAYAR_20','PERBAIKI_SENDIRI','GANTI_ALAT_SAMA') NOT NULL,
  `jumlah_denda` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('BELUM_LUNAS','LUNAS') DEFAULT 'BELUM_LUNAS',
  `tanggal_denda` date DEFAULT (curdate()),
  `tanggal_lunas` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `denda`
--


-- --------------------------------------------------------

--
-- Table structure for table `detail_booking`
--

CREATE TABLE `detail_booking` (
  `id_detail_booking` int NOT NULL,
  `id_booking` int NOT NULL,
  `id_alat` int NOT NULL,
  `jumlah` int NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_booking`
--


-- --------------------------------------------------------

--
-- Table structure for table `detail_peminjaman`
--

CREATE TABLE `detail_peminjaman` (
  `id_detail` int NOT NULL,
  `id_peminjaman` int NOT NULL,
  `id_alat` int NOT NULL,
  `jumlah` int NOT NULL DEFAULT '1',
  `status_alat` enum('NORMAL','RUSAK','HILANG') DEFAULT 'NORMAL',
  `catatan_alat` text,
  `status_pengembalian` enum('BELUM','DIAJUKAN','DISETUJUI') DEFAULT 'BELUM'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_peminjaman`
--


-- --------------------------------------------------------

--
-- Table structure for table `katagori`
--

CREATE TABLE `katagori` (
  `id_katagori` int NOT NULL,
  `nm_katagori` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `katagori`
--

INSERT INTO `katagori` (`id_katagori`, `nm_katagori`) VALUES
(2, 'Elektonik'),
(3, 'Olahraga'),
(4, 'Furnitur'),
(5, 'Perkakas');

-- --------------------------------------------------------

--
-- Table structure for table `log_booking`
--

CREATE TABLE `log_booking` (
  `id_log` int NOT NULL,
  `id_booking` int NOT NULL,
  `aksi` enum('BOOKING','SETUJUI','TOLAK','BATAL','EXPIRED','SELESAI') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `dilakukan_oleh` int NOT NULL,
  `waktu` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `catatan` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `log_booking`
--


-- --------------------------------------------------------

--
-- Table structure for table `log_denda`
--

CREATE TABLE `log_denda` (
  `id_log_denda` int NOT NULL,
  `id_denda` int NOT NULL,
  `id_user` int NOT NULL,
  `id_petugas` int DEFAULT NULL,
  `aksi` enum('DENDA_DIBUAT','DENDA_DIUBAH','DENDA_DIBAYAR','DENDA_LUNAS','DENDA_DIBATALKAN') NOT NULL,
  `jumlah` decimal(15,2) DEFAULT '0.00',
  `keterangan` text,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `log_denda`
--


-- --------------------------------------------------------

--
-- Table structure for table `log_peminjaman`
--

CREATE TABLE `log_peminjaman` (
  `id_log` int NOT NULL,
  `id_peminjaman` int NOT NULL,
  `aksi` enum('AJUKAN','SETUJUI','TOLAK','AMBIL','KEMBALI','RUSAK','HILANG','SELESAI','DIBATALKAN','DIPINJAM','EXPIRED') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `dilakukan_oleh` int NOT NULL,
  `waktu` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `catatan` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `log_peminjaman`
--


-- --------------------------------------------------------

--
-- Table structure for table `pembayaran_denda`
--

CREATE TABLE `pembayaran_denda` (
  `id_bayar` int NOT NULL,
  `id_denda` int NOT NULL,
  `jumlah_bayar` decimal(12,2) NOT NULL,
  `tanggal_bayar` date DEFAULT (curdate()),
  `metode` enum('CASH','TRANSFER','LAINNYA') DEFAULT 'CASH',
  `bukti` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pembayaran_denda`
--


-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int NOT NULL,
  `id_user` int NOT NULL,
  `id_booking` int DEFAULT NULL,
  `waktu_pinjam` datetime NOT NULL,
  `waktu_kembali_rencana` datetime NOT NULL,
  `waktu_kembali_asli` datetime DEFAULT NULL,
  `status` enum('PENDING','DISETUJUI','DITOLAK','DIBATALKAN','DIPINJAM','MENUNGGU_KONFIRMASI_KEMBALI','SELESAI','BERMASALAH','EXPIRED') DEFAULT 'PENDING',
  `disetujui_oleh` int DEFAULT NULL,
  `alasan_tolak` text,
  `catatan` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `tipe_durasi` enum('HARI','JAM') NOT NULL DEFAULT 'HARI'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `peminjaman`
--


-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `id_warga` int DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('USER','PETUGAS','ADMIN') DEFAULT 'USER',
  `status` enum('AKTIF','BLOKIR') DEFAULT 'AKTIF',
  `blokir_sampai` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `id_warga`, `username`, `password`, `role`, `status`, `blokir_sampai`, `created_at`) VALUES
(1, NULL, 'admin', '$2y$12$EZmpzmJtK/1Hwf/Zs6Ztau2sTFnC3eN191BAEX.dV4odfQ.yBtipe', 'ADMIN', 'AKTIF', NULL, CURRENT_TIMESTAMP);

-- --------------------------------------------------------

--
-- Table structure for table `warga`
--

CREATE TABLE `warga` (
  `id_warga` int NOT NULL,
  `nik` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `alamat` text,
  `no_hp` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `warga`
--


--
-- Indexes for dumped tables
--

--
-- Indexes for table `alat`
--
ALTER TABLE `alat`
  ADD PRIMARY KEY (`id_alat`),
  ADD KEY `id_katagori` (`id_katagori`);

--
-- Indexes for table `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`id_booking`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `disetujui_oleh` (`disetujui_oleh`),
  ADD KEY `idx_booking_status` (`status`);

--
-- Indexes for table `denda`
--
ALTER TABLE `denda`
  ADD PRIMARY KEY (`id_denda`),
  ADD KEY `id_detail` (`id_detail`),
  ADD KEY `idx_denda_status` (`status`);

--
-- Indexes for table `detail_booking`
--
ALTER TABLE `detail_booking`
  ADD PRIMARY KEY (`id_detail_booking`),
  ADD KEY `id_booking` (`id_booking`),
  ADD KEY `id_alat` (`id_alat`);

--
-- Indexes for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_peminjaman` (`id_peminjaman`),
  ADD KEY `id_alat` (`id_alat`);

--
-- Indexes for table `katagori`
--
ALTER TABLE `katagori`
  ADD PRIMARY KEY (`id_katagori`);

--
-- Indexes for table `log_booking`
--
ALTER TABLE `log_booking`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `id_booking` (`id_booking`),
  ADD KEY `dilakukan_oleh` (`dilakukan_oleh`);

--
-- Indexes for table `log_denda`
--
ALTER TABLE `log_denda`
  ADD PRIMARY KEY (`id_log_denda`),
  ADD KEY `id_denda` (`id_denda`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_petugas` (`id_petugas`);

--
-- Indexes for table `log_peminjaman`
--
ALTER TABLE `log_peminjaman`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `id_peminjaman` (`id_peminjaman`),
  ADD KEY `dilakukan_oleh` (`dilakukan_oleh`);

--
-- Indexes for table `pembayaran_denda`
--
ALTER TABLE `pembayaran_denda`
  ADD PRIMARY KEY (`id_bayar`),
  ADD KEY `id_denda` (`id_denda`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_booking` (`id_booking`),
  ADD KEY `disetujui_oleh` (`disetujui_oleh`),
  ADD KEY `idx_peminjaman_status` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `id_warga` (`id_warga`),
  ADD KEY `idx_users_status` (`status`);

--
-- Indexes for table `warga`
--
ALTER TABLE `warga`
  ADD PRIMARY KEY (`id_warga`),
  ADD UNIQUE KEY `nik` (`nik`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alat`
--
ALTER TABLE `alat`
  MODIFY `id_alat` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `booking`
--
ALTER TABLE `booking`
  MODIFY `id_booking` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `denda`
--
ALTER TABLE `denda`
  MODIFY `id_denda` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `detail_booking`
--
ALTER TABLE `detail_booking`
  MODIFY `id_detail_booking` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `katagori`
--
ALTER TABLE `katagori`
  MODIFY `id_katagori` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `log_booking`
--
ALTER TABLE `log_booking`
  MODIFY `id_log` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `log_denda`
--
ALTER TABLE `log_denda`
  MODIFY `id_log_denda` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `log_peminjaman`
--
ALTER TABLE `log_peminjaman`
  MODIFY `id_log` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `pembayaran_denda`
--
ALTER TABLE `pembayaran_denda`
  MODIFY `id_bayar` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `warga`
--
ALTER TABLE `warga`
  MODIFY `id_warga` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `alat`
--
ALTER TABLE `alat`
  ADD CONSTRAINT `alat_ibfk_1` FOREIGN KEY (`id_katagori`) REFERENCES `katagori` (`id_katagori`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `booking`
--
ALTER TABLE `booking`
  ADD CONSTRAINT `booking_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `booking_ibfk_2` FOREIGN KEY (`disetujui_oleh`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `denda`
--
ALTER TABLE `denda`
  ADD CONSTRAINT `denda_ibfk_1` FOREIGN KEY (`id_detail`) REFERENCES `detail_peminjaman` (`id_detail`);

--
-- Constraints for table `detail_booking`
--
ALTER TABLE `detail_booking`
  ADD CONSTRAINT `detail_booking_ibfk_1` FOREIGN KEY (`id_booking`) REFERENCES `booking` (`id_booking`),
  ADD CONSTRAINT `detail_booking_ibfk_2` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`);

--
-- Constraints for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  ADD CONSTRAINT `detail_peminjaman_ibfk_1` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`),
  ADD CONSTRAINT `detail_peminjaman_ibfk_2` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`);

--
-- Constraints for table `log_booking`
--
ALTER TABLE `log_booking`
  ADD CONSTRAINT `log_booking_ibfk_1` FOREIGN KEY (`id_booking`) REFERENCES `booking` (`id_booking`),
  ADD CONSTRAINT `log_booking_ibfk_2` FOREIGN KEY (`dilakukan_oleh`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `log_denda`
--
ALTER TABLE `log_denda`
  ADD CONSTRAINT `log_denda_ibfk_1` FOREIGN KEY (`id_denda`) REFERENCES `denda` (`id_denda`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `log_denda_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `log_denda_ibfk_3` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `log_peminjaman`
--
ALTER TABLE `log_peminjaman`
  ADD CONSTRAINT `log_peminjaman_ibfk_1` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`),
  ADD CONSTRAINT `log_peminjaman_ibfk_2` FOREIGN KEY (`dilakukan_oleh`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `pembayaran_denda`
--
ALTER TABLE `pembayaran_denda`
  ADD CONSTRAINT `pembayaran_denda_ibfk_1` FOREIGN KEY (`id_denda`) REFERENCES `denda` (`id_denda`);

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `peminjaman_ibfk_2` FOREIGN KEY (`id_booking`) REFERENCES `booking` (`id_booking`),
  ADD CONSTRAINT `peminjaman_ibfk_3` FOREIGN KEY (`disetujui_oleh`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`id_warga`) REFERENCES `warga` (`id_warga`);
COMMIT;

-- ============================================================
-- PATCH KERANJANG + STORED PROCEDURES TAMBAHAN
-- ============================================================

CREATE TABLE IF NOT EXISTS `keranjang` (
  `id_keranjang` int NOT NULL AUTO_INCREMENT,
  `id_user`      int NOT NULL,
  `tipe`         enum('PINJAM','BOOKING') NOT NULL DEFAULT 'PINJAM',
  `created_at`   timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_keranjang`),
  KEY `id_user` (`id_user`),
  CONSTRAINT `keranjang_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel keranjang_item (detail per alat)
CREATE TABLE IF NOT EXISTS `keranjang_item` (
  `id_item`       int NOT NULL AUTO_INCREMENT,
  `id_keranjang`  int NOT NULL,
  `id_katagori`   int NOT NULL,
  `nama_alat`   varchar(100) NOT NULL,
  `jumlah`        int NOT NULL DEFAULT 1,
  `created_at`    timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_item`),
  KEY `id_keranjang` (`id_keranjang`),
  KEY `id_katagori` (`id_katagori`),
  CONSTRAINT `keranjang_item_ibfk_1` FOREIGN KEY (`id_keranjang`) REFERENCES `keranjang` (`id_keranjang`) ON DELETE CASCADE,
  CONSTRAINT `keranjang_item_ibfk_2` FOREIGN KEY (`id_katagori`) REFERENCES `katagori` (`id_katagori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. Function: Validasi batas maksimal durasi (7 hari)
-- ============================================================
DROP FUNCTION IF EXISTS `fn_validasi_max_hari`;
DELIMITER $$
CREATE FUNCTION `fn_validasi_max_hari`(
    `p_waktu_mulai` DATETIME,
    `p_waktu_selesai` DATETIME
) RETURNS TINYINT DETERMINISTIC
BEGIN
    DECLARE v_durasi_hari INT;
    SET v_durasi_hari = DATEDIFF(p_waktu_selesai, p_waktu_mulai);
    -- Kembalikan 1 jika valid (≤7 hari), 0 jika melebihi batas
    IF v_durasi_hari > 7 THEN
        RETURN 0;
    END IF;
    RETURN 1;
END$$
DELIMITER ;

-- ============================================================
-- 4. Function: Hitung stok tersedia untuk satu jenis alat
--    pada rentang waktu tertentu (dipakai oleh procedure cek)
-- ============================================================
DROP FUNCTION IF EXISTS `fn_stok_tersedia`;
DELIMITER $$
CREATE FUNCTION `fn_stok_tersedia`(
    `p_id_katagori` INT,
    `p_nama_alat` VARCHAR(100),
    `p_waktu_mulai` DATETIME,
    `p_waktu_selesai` DATETIME
) RETURNS INT READS SQL DATA
BEGIN
    DECLARE v_total   INT DEFAULT 0;
    DECLARE v_dipakai_booking INT DEFAULT 0;
    DECLARE v_dipakai_pinjam  INT DEFAULT 0;

    -- Total unit BAIK + tersedia secara fisik
    SELECT COUNT(*) INTO v_total
    FROM alat
    WHERE id_katagori = p_id_katagori
      AND nama_alat = p_nama_alat
      AND kondisi = 'BAIK'
      AND status = 'tersedia';

    -- Dipakai oleh booking aktif yg tumpang tindih
    SELECT COALESCE(SUM(db.jumlah), 0) INTO v_dipakai_booking
    FROM booking b
    JOIN detail_booking db ON b.id_booking = db.id_booking
    JOIN alat br ON db.id_alat = br.id_alat
    WHERE br.id_katagori = p_id_katagori
      AND br.nama_alat = p_nama_alat
      AND b.status IN ('PENDING','DISETUJUI')
      AND b.waktu_mulai  < p_waktu_selesai
      AND b.waktu_selesai > p_waktu_mulai;

    -- Dipakai oleh peminjaman aktif yg tumpang tindih
    SELECT COALESCE(SUM(dp.jumlah), 0) INTO v_dipakai_pinjam
    FROM peminjaman p
    JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
    JOIN alat br ON dp.id_alat = br.id_alat
    WHERE br.id_katagori = p_id_katagori
      AND br.nama_alat = p_nama_alat
      AND p.status IN ('PENDING','DISETUJUI','DIPINJAM','BERMASALAH')
      AND p.waktu_pinjam           < p_waktu_selesai
      AND p.waktu_kembali_rencana  > p_waktu_mulai;

    RETURN GREATEST(0, v_total - v_dipakai_booking - v_dipakai_pinjam);
END$$
DELIMITER ;

-- ============================================================
-- 5. Procedure: Cek ketersediaan seluruh item keranjang
--    OUT: JSON string hasil cek setiap item
--    OUT: semua_tersedia (1=OK, 0=ada yg kurang)
-- ============================================================
DROP PROCEDURE IF EXISTS `sp_cek_keranjang`;
DELIMITER $$
CREATE PROCEDURE `sp_cek_keranjang`(
    IN  `p_id_keranjang` INT,
    IN  `p_waktu_mulai`  DATETIME,
    IN  `p_waktu_selesai` DATETIME,
    OUT `p_hasil_json`   LONGTEXT,
    OUT `p_semua_ok`     TINYINT
)
BEGIN
    DECLARE v_id_item      INT;
    DECLARE v_id_katagori  INT;
    DECLARE v_nama_alat  VARCHAR(100);
    DECLARE v_jumlah_minta INT;
    DECLARE v_stok_ada     INT;
    DECLARE v_done         INT DEFAULT 0;
    DECLARE v_json         LONGTEXT DEFAULT '[';
    DECLARE v_first        INT DEFAULT 1;
    DECLARE v_semua_ok     TINYINT DEFAULT 1;
    DECLARE v_durasi_ok    TINYINT DEFAULT 1;

    DECLARE cur CURSOR FOR
        SELECT ki.id_item, ki.id_katagori, ki.nama_alat, ki.jumlah
        FROM keranjang_item ki
        WHERE ki.id_keranjang = p_id_keranjang;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

    -- Validasi batas 7 hari
    SET v_durasi_ok = fn_validasi_max_hari(p_waktu_mulai, p_waktu_selesai);

    IF v_durasi_ok = 0 THEN
        SET p_hasil_json = '[]';
        SET p_semua_ok = 0;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Batas maksimal peminjaman adalah 7 hari';
    END IF;

    OPEN cur;
    read_loop: LOOP
        FETCH cur INTO v_id_item, v_id_katagori, v_nama_alat, v_jumlah_minta;
        IF v_done THEN LEAVE read_loop; END IF;

        SET v_stok_ada = fn_stok_tersedia(v_id_katagori, v_nama_alat, p_waktu_mulai, p_waktu_selesai);

        IF v_stok_ada < v_jumlah_minta THEN
            SET v_semua_ok = 0;
        END IF;

        IF v_first = 0 THEN SET v_json = CONCAT(v_json, ','); END IF;
        SET v_first = 0;

        SET v_json = CONCAT(v_json,
            '{"id_item":', v_id_item,
            ',"id_katagori":', v_id_katagori,
            ',"nama_alat":"', REPLACE(v_nama_alat, '"', '\\"'), '"',
            ',"jumlah_minta":', v_jumlah_minta,
            ',"stok_tersedia":', v_stok_ada,
            ',"ok":', IF(v_stok_ada >= v_jumlah_minta, 'true', 'false'),
            '}'
        );
    END LOOP;
    CLOSE cur;

    SET v_json = CONCAT(v_json, ']');
    SET p_hasil_json = v_json;
    SET p_semua_ok   = v_semua_ok;
END$$
DELIMITER ;

-- ============================================================
-- 6. Procedure: Submit peminjaman dari keranjang
-- ============================================================
DROP PROCEDURE IF EXISTS `sp_submit_pinjam_keranjang`;
DELIMITER $$
CREATE PROCEDURE `sp_submit_pinjam_keranjang`(
    IN  `p_id_keranjang`  INT,
    IN  `p_id_user`       INT,
    IN  `p_tipe_durasi`   ENUM('JAM','HARI'),
    IN  `p_waktu_mulai`   DATETIME,
    IN  `p_waktu_selesai` DATETIME,
    OUT `p_id_peminjaman` INT,
    OUT `p_error_msg`     VARCHAR(500)
)
sp_submit_pinjam_keranjang:BEGIN
    DECLARE v_id_item       INT;
    DECLARE v_id_katagori   INT;
    DECLARE v_nama_alat   VARCHAR(100);
    DECLARE v_jumlah_minta  INT;
    DECLARE v_stok_ada      INT;
    DECLARE v_done          INT DEFAULT 0;
    DECLARE v_durasi_ok     TINYINT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET p_id_peminjaman = NULL;
    SET p_error_msg     = NULL;

    -- Validasi 7 hari
    SET v_durasi_ok = fn_validasi_max_hari(p_waktu_mulai, p_waktu_selesai);
    IF v_durasi_ok = 0 THEN
        SET p_error_msg = 'Batas maksimal peminjaman adalah 7 hari';
        LEAVE sp_submit_pinjam_keranjang;
    END IF;

    START TRANSACTION;

    -- Cek semua item cukup stoknya
    BEGIN
        DECLARE cur2 CURSOR FOR
            SELECT ki.id_item, ki.id_katagori, ki.nama_alat, ki.jumlah
            FROM keranjang_item ki
            WHERE ki.id_keranjang = p_id_keranjang;
        DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

        OPEN cur2;
        chk_loop: LOOP
            FETCH cur2 INTO v_id_item, v_id_katagori, v_nama_alat, v_jumlah_minta;
            IF v_done THEN LEAVE chk_loop; END IF;

            SET v_stok_ada = fn_stok_tersedia(v_id_katagori, v_nama_alat, p_waktu_mulai, p_waktu_selesai);
            IF v_stok_ada < v_jumlah_minta THEN
                SET p_error_msg = CONCAT('Stok tidak cukup untuk: ', v_nama_alat,
                    ' (dibutuhkan: ', v_jumlah_minta, ', tersedia: ', v_stok_ada, ')');
                CLOSE cur2;
                ROLLBACK;
                LEAVE sp_submit_pinjam_keranjang;
            END IF;
        END LOOP;
        CLOSE cur2;
    END;

    -- Insert header peminjaman
    INSERT INTO peminjaman (id_user, waktu_pinjam, waktu_kembali_rencana, status, tipe_durasi)
    VALUES (p_id_user, p_waktu_mulai, p_waktu_selesai, 'PENDING', p_tipe_durasi);
    SET p_id_peminjaman = LAST_INSERT_ID();

    -- Insert detail per item
    BEGIN
        DECLARE v_done2 INT DEFAULT 0;
        DECLARE cur3 CURSOR FOR
            SELECT ki.id_katagori, ki.nama_alat, ki.jumlah
            FROM keranjang_item ki
            WHERE ki.id_keranjang = p_id_keranjang;
        DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done2 = 1;

        OPEN cur3;
        ins_loop: LOOP
            FETCH cur3 INTO v_id_katagori, v_nama_alat, v_jumlah_minta;
            IF v_done2 THEN LEAVE ins_loop; END IF;

            -- Ambil unit fisik sebanyak jumlah_minta
            INSERT INTO detail_peminjaman (id_peminjaman, id_alat, jumlah)
            SELECT p_id_peminjaman, br.id_alat, 1
            FROM alat br
            WHERE br.id_katagori = v_id_katagori
              AND br.nama_alat  = v_nama_alat
              AND br.kondisi      = 'BAIK'
              AND br.status       = 'tersedia'
              AND br.id_alat NOT IN (
                  SELECT dp2.id_alat FROM detail_peminjaman dp2
                  WHERE dp2.id_peminjaman = p_id_peminjaman
              )
            LIMIT v_jumlah_minta;
        END LOOP;
        CLOSE cur3;
    END;

    -- Log
    INSERT INTO log_peminjaman (id_peminjaman, aksi, dilakukan_oleh, catatan)
    VALUES (p_id_peminjaman, 'AJUKAN', p_id_user, 'User mengajukan peminjaman via keranjang');

    -- Hapus keranjang setelah berhasil
    DELETE FROM keranjang WHERE id_keranjang = p_id_keranjang;

    COMMIT;
END sp_submit_pinjam_keranjang$$
DELIMITER ;

-- ============================================================
-- 7. Procedure: Submit booking dari keranjang
-- ============================================================
DROP PROCEDURE IF EXISTS `sp_submit_booking_keranjang`;
DELIMITER $$
CREATE PROCEDURE `sp_submit_booking_keranjang`(
    IN  `p_id_keranjang`    INT,
    IN  `p_id_user`         INT,
    IN  `p_tipe_durasi`     ENUM('JAM','HARI'),
    IN  `p_tanggal_booking` DATE,
    IN  `p_waktu_mulai`     DATETIME,
    IN  `p_waktu_selesai`   DATETIME,
    OUT `p_id_booking`      INT,
    OUT `p_error_msg`       VARCHAR(500)
)
sp_submit_booking_keranjang:BEGIN
    DECLARE v_id_katagori   INT;
    DECLARE v_nama_alat   VARCHAR(100);
    DECLARE v_jumlah_minta  INT;
    DECLARE v_stok_ada      INT;
    DECLARE v_done          INT DEFAULT 0;
    DECLARE v_durasi_ok     TINYINT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET p_id_booking = NULL;
    SET p_error_msg  = NULL;

    -- Validasi 7 hari
    SET v_durasi_ok = fn_validasi_max_hari(p_waktu_mulai, p_waktu_selesai);
    IF v_durasi_ok = 0 THEN
        SET p_error_msg = 'Batas maksimal booking adalah 7 hari';
        LEAVE sp_submit_booking_keranjang;
    END IF;

    START TRANSACTION;

    -- Cek stok semua item
    BEGIN
        DECLARE cur4 CURSOR FOR
            SELECT ki.id_katagori, ki.nama_alat, ki.jumlah
            FROM keranjang_item ki
            WHERE ki.id_keranjang = p_id_keranjang;
        DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

        OPEN cur4;
        chk2: LOOP
            FETCH cur4 INTO v_id_katagori, v_nama_alat, v_jumlah_minta;
            IF v_done THEN LEAVE chk2; END IF;

            SET v_stok_ada = fn_stok_tersedia(v_id_katagori, v_nama_alat, p_waktu_mulai, p_waktu_selesai);
            IF v_stok_ada < v_jumlah_minta THEN
                SET p_error_msg = CONCAT('Stok tidak cukup untuk: ', v_nama_alat,
                    ' (dibutuhkan: ', v_jumlah_minta, ', tersedia: ', v_stok_ada, ')');
                CLOSE cur4;
                ROLLBACK;
                LEAVE sp_submit_booking_keranjang;
            END IF;
        END LOOP;
        CLOSE cur4;
    END;

    -- Insert header booking
    INSERT INTO booking (id_user, tanggal_booking, waktu_mulai, waktu_selesai, status, tipe_durasi)
    VALUES (p_id_user, p_tanggal_booking, p_waktu_mulai, p_waktu_selesai, 'PENDING', p_tipe_durasi);
    SET p_id_booking = LAST_INSERT_ID();

    -- Insert detail per item
    BEGIN
        DECLARE v_done3 INT DEFAULT 0;
        DECLARE cur5 CURSOR FOR
            SELECT ki.id_katagori, ki.nama_alat, ki.jumlah
            FROM keranjang_item ki
            WHERE ki.id_keranjang = p_id_keranjang;
        DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done3 = 1;

        OPEN cur5;
        ins2: LOOP
            FETCH cur5 INTO v_id_katagori, v_nama_alat, v_jumlah_minta;
            IF v_done3 THEN LEAVE ins2; END IF;

            INSERT INTO detail_booking (id_booking, id_alat, jumlah)
            SELECT p_id_booking, br.id_alat, 1
            FROM alat br
            WHERE br.id_katagori = v_id_katagori
              AND br.nama_alat  = v_nama_alat
              AND br.kondisi      = 'BAIK'
              AND br.status       = 'tersedia'
              AND br.id_alat NOT IN (
                  SELECT db2.id_alat FROM detail_booking db2
                  WHERE db2.id_booking = p_id_booking
              )
            LIMIT v_jumlah_minta;
        END LOOP;
        CLOSE cur5;
    END;

    -- Log
    INSERT INTO log_booking (id_booking, aksi, dilakukan_oleh, catatan)
    VALUES (p_id_booking, 'BOOKING', p_id_user, 'User mengajukan booking via keranjang');

    -- Hapus keranjang
    DELETE FROM keranjang WHERE id_keranjang = p_id_keranjang;

    COMMIT;
END sp_submit_booking_keranjang$$
DELIMITER ;


-- ============================================================
-- TABEL LOG LOGIN (Aktivitas Login & Logout)
-- ============================================================

SET FOREIGN_KEY_CHECKS = 1;

DROP TABLE IF EXISTS `log_login`;
CREATE TABLE `log_login` (
  `id_log`      INT          NOT NULL AUTO_INCREMENT,
  `id_user`     INT          NULL,
  `username`    VARCHAR(100) NOT NULL,
  `aksi`        ENUM('LOGIN','LOGOUT','LOGIN_GAGAL') NOT NULL,
  `role`        VARCHAR(20)  NULL,
  `ip_address`  VARCHAR(45)  NULL,
  `user_agent`  TEXT         NULL,
  `keterangan`  TEXT         NULL,
  `waktu`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `idx_id_user` (`id_user`),
  KEY `idx_aksi`    (`aksi`),
  KEY `idx_waktu`   (`waktu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Log aktivitas login dan logout seluruh pengguna';

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;