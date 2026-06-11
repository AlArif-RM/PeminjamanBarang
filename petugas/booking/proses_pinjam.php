<?php
// petugas/booking/proses_pinjam.php
// Proses konversi booking yang disetujui menjadi peminjaman aktif
// Membuat record peminjaman dan mengubah status alat menjadi dipinjam
require_once "../../config/auth_check.php";
requireRole("PETUGAS");

$id_booking = (int)($_GET["id"] ?? 0);
if (!$id_booking) {
    header("Location: list.php?err=invalid");
    exit;
}

// Ambil data booking + info warga
$stmt = $pdo->prepare("
    SELECT b.*, u.username, w.nama
    FROM booking b
    JOIN users u ON b.id_user=u.id_user
    LEFT JOIN warga w ON u.id_warga=w.id_warga
    WHERE b.id_booking=?
");
$stmt->execute([$id_booking]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    header("Location: list.php?err=notfound");
    exit;
}

if ($booking['status'] != 'DISETUJUI') {
    header("Location: list.php?err=status");
    exit;
}

// Cek apakah sudah ada peminjaman dari booking ini
$cekPinjam = $pdo->prepare("SELECT id_peminjaman FROM peminjaman WHERE id_booking=? LIMIT 1");
$cekPinjam->execute([$id_booking]);
if ($cekPinjam->fetch()) {
    header("Location: list.php?err=sudahdiproses");
    exit;
}

// Cek waktu mulai sudah tiba
$now   = new DateTime();
$mulai = new DateTime($booking['waktu_mulai']);
if ($now < $mulai) {
    header("Location: list.php?err=belumwaktu&tgl=" . urlencode($mulai->format('d M Y H:i')));
    exit;
}

// Pastikan detail booking ada
$stmtDetail = $pdo->prepare("SELECT 1 FROM detail_booking WHERE id_booking=? LIMIT 1");
$stmtDetail->execute([$id_booking]);
if (!$stmtDetail->fetchColumn()) {
    header("Location: list.php?err=nodetail");
    exit;
}

try {
    // CALL stored procedure: akan handle insert peminjaman + salin detail + update status alat + update booking + log
    $pdo->exec("SET @new_id_peminjaman := NULL");
    $call = $pdo->prepare("CALL sp_booking_convert_to_peminjaman(?, ?, @new_id_peminjaman)");
    $call->execute([$id_booking, $_SESSION['id_user']]);

    $get = $pdo->query("SELECT @new_id_peminjaman AS id_peminjaman");
    $id_peminjaman = (int)($get->fetch(PDO::FETCH_ASSOC)['id_peminjaman'] ?? 0);

    if (!$id_peminjaman) {
        throw new Exception("Gagal membuat peminjaman dari booking (ID peminjaman tidak terbentuk)");
    }

    $namaPeminjam = $booking['nama'] ?? $booking['username'];
    header("Location: list.php?success=" . urlencode("✓ Peminjaman #{$id_peminjaman} berhasil dibuat untuk {$namaPeminjam}. Alat sudah berstatus DIPINJAM."));
    exit;

} catch (Exception $e) {
    header("Location: list.php?err=" . urlencode("Gagal: " . $e->getMessage()));
    exit;
}
