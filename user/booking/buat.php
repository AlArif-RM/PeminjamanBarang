<?php
// user/booking/buat.php
// Halaman untuk mengajukan booking alat inventaris desa
// Hanya bisa diakses oleh USER yang sudah login dan akunnya aktif

require_once "../../config/auth_check.php";
requireRole("USER"); // Pastikan yang mengakses adalah USER biasa
require_once "../../config/cek_akun_aktif.php";

// Ambil ID user dari session
$id_user    = $_SESSION["id_user"];

// Cek status akun (aktif/blokir/ada denda, dsb)
$statusAkun = cekStatusAkun($pdo, $id_user);

// Jika akun tidak aktif, redirect dengan pesan error
if (!$statusAkun['aktif']) {
    $_SESSION['flash_error'] = $statusAkun['alasan'];
    header("Location: ../alat/list.php");
    exit;
}

// Cek apakah user sedang dalam status blokir
$stmtUser = $pdo->prepare("SELECT status, blokir_sampai FROM users WHERE id_user = ?");
$stmtUser->execute([$id_user]);
$userData = $stmtUser->fetch(PDO::FETCH_ASSOC);

if ($userData && $userData["status"] == STATUS_BLOKIR) {
    // User diblokir: redirect dengan informasi tanggal berakhirnya blokir
    $tanggalBlokir = $userData["blokir_sampai"] ?? "-";
    header("Location: ../alat/list.php?blocked=1&tanggal=$tanggalBlokir");
    exit;
}

// Ambil semua kategori untuk keperluan validasi dan tampilan
$kategoriList = $pdo->query("SELECT * FROM katagori ORDER BY nm_katagori ASC")->fetchAll(PDO::FETCH_ASSOC);

// Ambil parameter dari URL (dikirim dari halaman list alat)
$id_katagori_get = isset($_GET["id_katagori"]) ? (int)$_GET["id_katagori"] : 0;
$nama_alat_get = $_GET["nama_alat"] ?? "";

// Variabel untuk menyimpan data yang sudah tervalidasi
$nm_katagori_get   = "";
$nama_alat_valid = "";

// Validasi bahwa kategori dan nama alat dari URL benar-benar ada di database
if ($id_katagori_get > 0 && !empty($nama_alat_get)) {
    // Cek apakah kategori ada
    $stmt = $pdo->prepare("SELECT nm_katagori FROM katagori WHERE id_katagori = ?");
    $stmt->execute([$id_katagori_get]);
    $kat = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($kat) {
        $nm_katagori_get = $kat["nm_katagori"];

        // Cek apakah nama alat ada di kategori tersebut
        $stmt2 = $pdo->prepare("SELECT DISTINCT nama_alat FROM alat WHERE id_katagori = ? AND nama_alat = ?");
        $stmt2->execute([$id_katagori_get, $nama_alat_get]);
        $br = $stmt2->fetch(PDO::FETCH_ASSOC);
        if ($br) $nama_alat_valid = $br["nama_alat"];
    }
}

$error  = "";
$sukses = "";

// Jika parameter URL tidak valid, set error
if ($id_katagori_get <= 0 || empty($nama_alat_valid)) {
    $error = "Data kategori / alat tidak valid! Silakan pilih alat dari list.";
}

// ─── FUNGSI AMBIL ALAT FISIK TERSEDIA UNTUK BOOKING ────────────────────────
// Mencari unit alat yang tidak sedang di-booking atau dipinjam pada rentang waktu
function ambilAlatFisikTersedia($pdo, $id_katagori, $nama_alat, $mulai, $selesai, $jumlah) {
    $stmt = $pdo->prepare("
        SELECT br.id_alat FROM alat br
        WHERE br.id_katagori = ? AND br.nama_alat = ? AND br.kondisi = 'BAIK' AND br.status = 'tersedia'
        -- Exclude alat yang sudah di-booking pada rentang waktu yang sama
        AND br.id_alat NOT IN (
            SELECT db.id_alat FROM booking b JOIN detail_booking db ON b.id_booking = db.id_booking
            WHERE b.status IN ('PENDING','DISETUJUI') AND b.waktu_mulai < ? AND b.waktu_selesai > ?
        )
        -- Exclude alat yang sedang dipinjam pada rentang waktu yang sama
        AND br.id_alat NOT IN (
            SELECT dp.id_alat FROM peminjaman p JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
            WHERE p.status IN ('PENDING','DISETUJUI','DIPINJAM') AND p.waktu_pinjam < ? AND p.waktu_kembali_rencana > ?
        )
        LIMIT $jumlah
    ");
    $stmt->execute([$id_katagori, $nama_alat, $selesai, $mulai, $selesai, $mulai]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ─── PROSES FORM SUBMIT BOOKING ───────────────────────────────────────────────
if (isset($_POST["submit_booking"])) {
    // Ambil input dari form
    $id_katagori = (int)($_POST["id_katagori"] ?? 0);
    $nama_alat = $_POST["nama_alat"] ?? "";
    $tipe_durasi = $_POST["tipe_durasi"] ?? "HARI";
    $jumlah      = (int)($_POST["jumlah"] ?? 0);

    // Validasi field wajib
    if ($id_katagori <= 0 || empty($nama_alat) || $jumlah <= 0) {
        $error = "Kategori, Nama Alat, dan Jumlah wajib diisi!";
    }

    // Validasi kategori di database
    if (empty($error)) {
        $stmtKat = $pdo->prepare("SELECT nm_katagori FROM katagori WHERE id_katagori = ?");
        $stmtKat->execute([$id_katagori]);
        $katData = $stmtKat->fetch(PDO::FETCH_ASSOC);
        if (!$katData) { $error = "Kategori tidak valid!"; }

        // Validasi nama alat di database
        $stmtBr = $pdo->prepare("SELECT DISTINCT nama_alat FROM alat WHERE id_katagori = ? AND nama_alat = ?");
        $stmtBr->execute([$id_katagori, $nama_alat]);
        if (!$stmtBr->fetch(PDO::FETCH_ASSOC)) { $error = "Nama alat tidak valid!"; }
    }

    // Proses waktu berdasarkan tipe durasi
    if (empty($error)) {
        if ($tipe_durasi == "HARI") {
            // Tipe HARI: ambil tanggal mulai dan selesai
            $tgl_mulai   = $_POST["tgl_mulai"] ?? "";
            $tgl_selesai = $_POST["tgl_selesai"] ?? "";
            if (empty($tgl_mulai) || empty($tgl_selesai)) {
                $error = "Tanggal mulai dan selesai wajib diisi!";
            } else {
                // Set waktu: mulai awal hari, selesai akhir hari
                $mulai           = $tgl_mulai . " 00:00:00";
                $selesai         = $tgl_selesai . " 23:59:59";
                $tanggal_booking = $tgl_mulai;
            }
        } else {
            // Tipe JAM: ambil tanggal, jam mulai, dan jam selesai
            $tgl         = $_POST["tgl_jam"] ?? "";
            $jam_mulai   = $_POST["jam_mulai"] ?? "";
            $jam_selesai = $_POST["jam_selesai"] ?? "";
            if (empty($tgl) || empty($jam_mulai) || empty($jam_selesai)) {
                $error = "Tanggal dan jam wajib diisi!";
            } else {
                $mulai           = $tgl . " " . $jam_mulai . ":00";
                $selesai         = $tgl . " " . $jam_selesai . ":00";
                $tanggal_booking = $tgl;
            }
        }
    }

    // Validasi logika: waktu selesai harus setelah waktu mulai
    if (empty($error)) {
        if (strtotime($selesai) <= strtotime($mulai)) {
            $error = "Waktu selesai harus lebih besar dari waktu mulai!";
        }
    }

    // Proses penyimpanan booking ke database
    if (empty($error)) {
        // Ambil unit alat yang tersedia pada rentang waktu booking
        $alatTersedia = ambilAlatFisikTersedia($pdo, $id_katagori, $nama_alat, $mulai, $selesai, $jumlah);

        if (count($alatTersedia) < $jumlah) {
            // Stok tidak mencukupi
            $error = "Stok tidak mencukupi! Tersedia hanya: " . count($alatTersedia) . " unit";
        } else {
            // Mulai transaksi database
            $pdo->beginTransaction();
            try {
                // Insert record booking utama
                $stmt = $pdo->prepare("INSERT INTO booking (id_user, tanggal_booking, waktu_mulai, waktu_selesai, status, tipe_durasi) VALUES (?, ?, ?, ?, 'PENDING', ?)");
                $stmt->execute([$id_user, $tanggal_booking, $mulai, $selesai, $tipe_durasi]);
                $id_booking = $pdo->lastInsertId();

                // Insert detail booking untuk setiap unit alat yang dipilih
                foreach ($alatTersedia as $br) {
                    $pdo->prepare("INSERT INTO detail_booking (id_booking, id_alat, jumlah) VALUES (?, ?, 1)")
                        ->execute([$id_booking, $br["id_alat"]]);
                }

                // Catat log bahwa user mengajukan booking
                $pdo->prepare("INSERT INTO log_booking (id_booking, aksi, dilakukan_oleh, catatan) VALUES (?, 'BOOKING', ?, 'User mengajukan booking')")
                    ->execute([$id_booking, $id_user]);

                // Commit transaksi jika semua berhasil
                $pdo->commit();
                header("Location: list.php?success=booking_dibuat");
                exit;
            } catch (Exception $e) {
                // Rollback jika ada error
                $pdo->rollBack();
                $error = "Gagal booking: " . $e->getMessage();
            }
        }
    }
}

// ─── SETUP HALAMAN ────────────────────────────────────────────────────────────
$pageTitle    = "Booking Alat";
$pageSubtitle = "Ajukan booking alat inventaris desa";
$extraHead    = <<<HTML
<style>
.form-hero {
  background: linear-gradient(135deg, #0891b2 0%, #0e7490 55%, #164e63 100%);
  border-radius: var(--radius-xl) var(--radius-xl) 0 0;
  padding: 32px 32px 40px;
  position: relative; overflow: hidden;
}
.form-hero::before { content:''; position:absolute; top:-40px; right:-40px; width:200px; height:200px; border-radius:50%; background:rgba(255,255,255,0.07); }
.form-hero::after  { content:''; position:absolute; bottom:-30px; left:30px; width:120px; height:120px; border-radius:50%; background:rgba(255,255,255,0.04); }
.form-hero-badge { display:inline-flex; align-items:center; gap:6px; background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); border-radius:var(--radius-full); padding:4px 12px; font-size:11px; font-weight:600; color:rgba(255,255,255,0.85); margin-bottom:14px; letter-spacing:0.5px; position:relative; z-index:1; }
.form-hero-icon { width:64px; height:64px; background:rgba(255,255,255,0.15); border-radius:var(--radius-lg); display:flex; align-items:center; justify-content:center; font-size:28px; margin-bottom:14px; backdrop-filter:blur(8px); border:1px solid rgba(255,255,255,0.2); position:relative; z-index:1; }
.form-hero-title { font-size:22px; font-weight:700; color:#fff; margin:0 0 4px; position:relative; z-index:1; }
.form-hero-sub { font-size:13px; color:rgba(255,255,255,0.7); margin:0; position:relative; z-index:1; }
.alat-pill { display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.25); border-radius:var(--radius-full); padding:8px 14px; margin-top:14px; position:relative; z-index:1; backdrop-filter:blur(6px); }
.alat-pill-kat { font-size:11px; font-weight:600; color:rgba(255,255,255,0.6); }
.alat-pill-sep { color:rgba(255,255,255,0.3); }
.alat-pill-nama { font-size:13px; font-weight:700; color:#fff; }

.form-premium { background:#fff; border-radius:0 0 var(--radius-xl) var(--radius-xl); padding:32px; box-shadow:var(--shadow-xl); }

/* Tab pilihan tipe durasi */
.tipe-tabs { display:grid; grid-template-columns:1fr 1fr; gap:0; border:2px solid #e5e7eb; border-radius:var(--radius-md); overflow:hidden; margin-bottom:6px; }
.tipe-tab input { display:none; }
.tipe-tab-label { display:flex; align-items:center; justify-content:center; gap:8px; padding:12px 16px; cursor:pointer; transition:all 0.2s; font-size:13px; font-weight:600; color:#6b7280; background:#fafafa; border:none; }
.tipe-tab input:checked + .tipe-tab-label { background:linear-gradient(135deg, #0891b2, #0e7490); color:#fff; }

.field-wrap { margin-bottom:22px; }
.field-label { display:flex; align-items:center; gap:8px; font-size:12px; font-weight:600; color:#374151; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.6px; }
.field-label-icon { width:22px; height:22px; background:#cffafe; border-radius:6px; display:flex; align-items:center; justify-content:center; color:#0891b2; font-size:11px; }
.required-dot { width:6px; height:6px; background:var(--danger); border-radius:50%; margin-left:auto; }
.field-input { width:100%; padding:12px 16px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:14px; font-family:inherit; color:#111827; background:#fafafa; transition:all 0.2s; outline:none; box-sizing:border-box; }
.field-input:focus { border-color:#0891b2; background:#fff; box-shadow:0 0 0 4px rgba(8,145,178,0.08); }
.field-input[readonly] { background:#f3f4f6; color:#6b7280; }
.field-input::placeholder { color:#9ca3af; }
.field-hint { font-size:11.5px; color:#9ca3af; margin-top:6px; display:flex; align-items:center; gap:4px; }
.field-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.field-grid-3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; }

/* Animasi transisi input hari/jam */
.input-section { animation:fadeSlide 0.25s ease both; }
@keyframes fadeSlide { from{opacity:0;transform:translateY(-8px)} to{opacity:1;transform:translateY(0)} }

/* Panel hasil cek stok */
.stok-result { display:none; padding:14px 18px; border-radius:var(--radius-md); margin-bottom:16px; }
.stok-result.show { display:flex; align-items:center; gap:12px; animation:fadeIn 0.25s ease; }
.stok-result.ok  { background:#f0fdf4; border:1px solid #86efac; }
.stok-result.err { background:#fef2f2; border:1px solid #fecaca; }
.stok-number { font-size:28px; font-weight:800; font-family:'JetBrains Mono',monospace; }
.stok-number.ok  { color:#16a34a; }
.stok-number.err { color:#dc2626; }

.btn-cek { width:100%; padding:11px; background:#f0fdfa; color:#0891b2; border:2px solid #a5f3fc; border-radius:var(--radius-md); font-size:13px; font-weight:700; cursor:pointer; transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:8px; margin-bottom:16px; }
.btn-cek:hover { background:#cffafe; border-color:#22d3ee; }
.btn-cek.loading { opacity:0.7; pointer-events:none; }

.form-actions { display:flex; gap:12px; margin-top:20px; padding-top:24px; border-top:2px solid #f3f4f6; }
.btn-submit { flex:1; padding:13px 24px; background:linear-gradient(135deg, #0891b2 0%, #0e7490 100%); color:#fff; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:700; cursor:pointer; transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:8px; }
.btn-submit:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(8,145,178,0.35); }
.btn-submit:disabled { opacity:0.5; cursor:not-allowed; transform:none; box-shadow:none; }
.btn-cancel { padding:13px 20px; background:#f3f4f6; color:#6b7280; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; transition:all 0.2s; display:flex; align-items:center; gap:7px; white-space:nowrap; }
.btn-cancel:hover { background:#e5e7eb; color:#374151; }

.alert-premium { display:flex; align-items:flex-start; gap:12px; padding:14px 18px; background:#fef2f2; border:1px solid #fecaca; border-left:4px solid var(--danger); border-radius:var(--radius-md); margin-bottom:20px; font-size:13.5px; color:#991b1b; }
.alert-info-premium { display:flex; align-items:flex-start; gap:12px; padding:14px 18px; background:#f0fdfa; border:1px solid #99f6e4; border-left:4px solid #14b8a6; border-radius:var(--radius-md); margin-bottom:20px; font-size:13.5px; color:#0f766e; }

@keyframes fadeIn { from{opacity:0} to{opacity:1} }
/* form-container di-center dengan margin auto */
.form-container { animation:slideUp 0.4s cubic-bezier(.16,1,.3,1) both; }
@keyframes slideUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
</style>
HTML;
include "../../config/layout_user_top.php";
?>

<!-- form-container di-center menggunakan margin: 0 auto agar berada di tengah area konten -->
<div class="form-container" style="max-width:600px; margin: 0 auto;">

<?php if (!empty($error) && ($id_katagori_get <= 0 || empty($nama_alat_valid))): ?>
  <!-- Error khusus: parameter URL tidak valid, tampilkan dengan link kembali -->
  <div class="alert-premium">
    <i class="bi bi-exclamation-triangle-fill" style="font-size:16px;flex-shrink:0;margin-top:2px;"></i>
    <div>
      <div><?= htmlspecialchars($error) ?></div>
      <a href="../alat/list.php" style="color:#dc2626;font-weight:600;font-size:12px;margin-top:4px;display:inline-block;">← Kembali ke daftar alat</a>
    </div>
  </div>
<?php elseif (!empty($error)): ?>
  <!-- Error umum dari validasi form -->
  <div class="alert-premium">
    <i class="bi bi-exclamation-triangle-fill" style="font-size:16px;flex-shrink:0;margin-top:2px;"></i>
    <span><?= htmlspecialchars($error) ?></span>
  </div>
<?php endif; ?>

<?php if (empty($error) || ($id_katagori_get > 0 && !empty($nama_alat_valid))): ?>
<div>
  <!-- Hero Header -->
  <div class="form-hero">
    <div class="form-hero-badge"><i class="bi bi-calendar-event-fill"></i> PENGAJUAN BOOKING</div>
    <div class="form-hero-icon"><i class="bi bi-calendar-plus-fill"></i></div>
    <h2 class="form-hero-title">Booking Alat</h2>
    <p class="form-hero-sub">Ajukan pemesanan jadwal penggunaan alat inventaris desa</p>
    <?php if (!empty($nama_alat_valid)): ?>
    <!-- Pill menampilkan kategori dan nama alat yang akan di-booking -->
    <div class="alat-pill">
      <i class="bi bi-tags" style="color:rgba(255,255,255,0.6);"></i>
      <span class="alat-pill-kat"><?= htmlspecialchars($nm_katagori_get) ?></span>
      <span class="alat-pill-sep">›</span>
      <span class="alat-pill-nama"><?= htmlspecialchars($nama_alat_valid) ?></span>
    </div>
    <?php endif; ?>
  </div>

  <div class="form-premium">
    <?php if (!empty($nama_alat_valid)): ?>
    <form method="POST" id="formBooking">
      <!-- Hidden field: id_katagori dan nama_alat sebagai referensi alat -->
      <input type="hidden" name="id_katagori" id="id_katagori" value="<?= $id_katagori_get ?>">
      <input type="hidden" name="nama_alat" id="nama_alat" value="<?= htmlspecialchars($nama_alat_valid) ?>">

      <!-- Pilihan tipe durasi: Per Hari atau Per Jam -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-clock-fill"></i></span>
          Tipe Durasi
          <span class="required-dot"></span>
        </div>
        <div class="tipe-tabs">
          <label class="tipe-tab">
            <input type="radio" name="tipe_durasi" id="tipeHari" value="HARI" checked onchange="ubahInput()">
            <span class="tipe-tab-label"><i class="bi bi-sun"></i> Per Hari</span>
          </label>
          <label class="tipe-tab">
            <input type="radio" name="tipe_durasi" id="tipeJam" value="JAM" onchange="ubahInput()">
            <span class="tipe-tab-label"><i class="bi bi-clock"></i> Per Jam</span>
          </label>
        </div>
      </div>

      <!-- Input tanggal untuk tipe HARI (ditampilkan default) -->
      <div id="input_hari" class="input-section">
        <div class="field-grid-2">
          <div class="field-wrap">
            <div class="field-label"><span class="field-label-icon"><i class="bi bi-calendar-date"></i></span> Tanggal Mulai</div>
            <input type="date" name="tgl_mulai" id="tgl_mulai" class="field-input">
          </div>
          <div class="field-wrap">
            <div class="field-label"><span class="field-label-icon"><i class="bi bi-calendar-check"></i></span> Tanggal Selesai</div>
            <input type="date" name="tgl_selesai" id="tgl_selesai" class="field-input">
          </div>
        </div>
      </div>

      <!-- Input tanggal & jam untuk tipe JAM (disembunyikan default) -->
      <div id="input_jam" class="input-section" style="display:none;">
        <div class="field-grid-3">
          <div class="field-wrap">
            <div class="field-label"><span class="field-label-icon"><i class="bi bi-calendar3"></i></span> Tanggal</div>
            <input type="date" name="tgl_jam" id="tgl_jam" class="field-input">
          </div>
          <div class="field-wrap">
            <div class="field-label"><span class="field-label-icon"><i class="bi bi-clock"></i></span> Jam Mulai</div>
            <input type="time" name="jam_mulai" id="jam_mulai" class="field-input">
          </div>
          <div class="field-wrap">
            <div class="field-label"><span class="field-label-icon"><i class="bi bi-clock-fill"></i></span> Jam Selesai</div>
            <input type="time" name="jam_selesai" id="jam_selesai" class="field-input">
          </div>
        </div>
      </div>

      <!-- Tombol cek stok via AJAX -->
      <button type="button" class="btn-cek" id="btnCek" onclick="cekStok()">
        <i class="bi bi-search"></i> Cek Ketersediaan Stok
      </button>

      <!-- Container hasil cek stok (diisi oleh JS) -->
      <div class="stok-result" id="stokResult"></div>

      <!-- Input jumlah unit yang ingin di-booking -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-stack"></i></span>
          Jumlah Unit
          <span class="required-dot"></span>
        </div>
        <input type="number" name="jumlah" id="jumlah" class="field-input" min="1" placeholder="1" required>
        <div class="field-hint"><i class="bi bi-info-circle"></i> Pastikan tidak melebihi stok tersedia</div>
      </div>

      <!-- Tombol aksi -->
      <div class="form-actions">
        <a href="../alat/list.php" class="btn-cancel"><i class="bi bi-arrow-left"></i> Batal</a>
        <button type="submit" name="submit_booking" class="btn-submit">
          <i class="bi bi-calendar-check-fill"></i> Ajukan Booking
        </button>
      </div>
    </form>
    <?php else: ?>
      <!-- Jika alat tidak valid, tampilkan tombol kembali saja -->
      <a href="../alat/list.php" class="btn-cancel"><i class="bi bi-arrow-left"></i> Kembali ke List Alat</a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
</div>

<script>
// ─── Toggle tampilan input berdasarkan tipe durasi ────────────────────────────
function ubahInput() {
  const tipe = document.querySelector('input[name=tipe_durasi]:checked')?.value || 'HARI';
  // Tampilkan input yang sesuai, sembunyikan yang lain
  document.getElementById('input_hari').style.display = (tipe === 'HARI') ? 'block' : 'none';
  document.getElementById('input_jam').style.display  = (tipe === 'JAM')  ? 'block' : 'none';
}
// Inisialisasi saat halaman dimuat
ubahInput();

// ─── Cek stok via AJAX ke cek_stok_ajax.php ──────────────────────────────────
function cekStok() {
  const btn = document.getElementById('btnCek');

  // Set state loading
  btn.classList.add('loading');
  btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Mengecek...';

  // Ambil nilai tipe dan waktu dari form
  const tipe = document.querySelector('input[name=tipe_durasi]:checked')?.value || 'HARI';
  let mulai = '', selesai = '';

  if (tipe === 'HARI') {
    const m = document.getElementById('tgl_mulai').value;
    const s = document.getElementById('tgl_selesai').value;
    mulai   = m + ' 00:00:00';
    selesai = s + ' 23:59:59';
  } else {
    const t  = document.getElementById('tgl_jam').value;
    const jm = document.getElementById('jam_mulai').value;
    const js = document.getElementById('jam_selesai').value;
    mulai    = t + ' ' + jm + ':00';
    selesai  = t + ' ' + js + ':00';
  }

  const res = document.getElementById('stokResult');

  // Validasi: pastikan waktu sudah diisi
  if (!mulai.trim().replace(' 00:00:00','') || !selesai.trim().replace(' 23:59:59','')) {
    res.className = 'stok-result err show';
    res.innerHTML = '<i class="bi bi-exclamation-circle" style="font-size:20px;color:#dc2626;"></i><div><div style="font-size:13px;font-weight:600;color:#991b1b;">Lengkapi data waktu terlebih dahulu!</div></div>';
    resetBtn(); return;
  }

  // Kirim request AJAX dengan FormData
  const fd = new FormData();
  fd.append('id_katagori', document.getElementById('id_katagori').value);
  fd.append('nama_alat', document.getElementById('nama_alat').value);
  fd.append('mulai', mulai);
  fd.append('selesai', selesai);

  fetch('cek_stok_ajax.php', { method: 'POST', body: fd })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      // Stok tersedia: tampilkan jumlah unit
      res.className = 'stok-result ok show';
      res.innerHTML = `<div class="stok-number ok">${data.stok}</div><div><div style="font-size:13px;font-weight:600;color:#166534;">Unit tersedia</div><div style="font-size:12px;color:#16a34a;margin-top:2px;">Siap untuk di-booking pada jadwal ini</div></div>`;
      // Set max jumlah input sesuai stok yang tersedia
      document.getElementById('jumlah').max = data.stok;
    } else {
      // Stok habis atau error
      res.className = 'stok-result err show';
      res.innerHTML = `<i class="bi bi-x-circle-fill" style="font-size:24px;color:#dc2626;flex-shrink:0;"></i><div style="font-size:13px;font-weight:600;color:#991b1b;">${data.message}</div>`;
    }
    resetBtn();
  })
  .catch(() => {
    res.className='stok-result err show';
    res.innerHTML='<span style="color:#dc2626;">Gagal menghubungi server.</span>';
    resetBtn();
  });
}

// ─── Reset tombol cek stok ke kondisi semula ──────────────────────────────────
function resetBtn() {
  const btn = document.getElementById('btnCek');
  btn.classList.remove('loading');
  btn.innerHTML = '<i class="bi bi-search"></i> Cek Ketersediaan Stok';
}
</script>

<?php include "../../config/layout_bottom.php"; ?>
