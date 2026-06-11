<?php
// user/peminjaman/buat.php
// Halaman untuk mengajukan peminjaman alat inventaris desa
// Hanya bisa diakses oleh USER yang sudah login dan akunnya aktif

require_once "../../config/auth_check.php";
requireRole("USER"); // Pastikan yang mengakses adalah USER biasa
require_once "../../config/cek_akun_aktif.php";

// Ambil ID user dari session
$id_user    = $_SESSION["id_user"];

// Cek status akun (aktif/blokir/ada denda, dsb)
$statusAkun = cekStatusAkun($pdo, $id_user);

// Jika akun tidak aktif (misalnya ada denda belum lunas), redirect dengan pesan error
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

// Ambil parameter alat dari URL (harus masuk dari tombol Pinjam di halaman list)
$id_katagori = $_GET["id_katagori"] ?? "";
$nama_alat = $_GET["nama_alat"] ?? "";

// Validasi parameter: keduanya wajib ada
if (empty($id_katagori) || empty($nama_alat)) die("Alat tidak valid! Harus masuk dari tombol Pinjam.");

// Ambil data kategori berdasarkan id_katagori
$stmtKat = $pdo->prepare("SELECT * FROM katagori WHERE id_katagori=?");
$stmtKat->execute([$id_katagori]);
$kat = $stmtKat->fetch(PDO::FETCH_ASSOC);
if (!$kat) die("Kategori tidak ditemukan!");

// ─── FUNGSI HITUNG STOK TOTAL TERSEDIA ───────────────────────────────────────
// Menghitung jumlah unit alat yang kondisi BAIK dan status tersedia
function hitungStokTotal($pdo, $nama_alat, $kategori) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM alat WHERE id_katagori=? AND nama_alat=? AND kondisi='BAIK' AND status='tersedia'");
    $stmt->execute([$kategori, $nama_alat]);
    return (int)$stmt->fetch(PDO::FETCH_ASSOC)["total"];
}

// ─── FUNGSI HITUNG STOK YANG SEDANG DIPAKAI ──────────────────────────────────
// Menghitung unit yang sedang di-booking atau dipinjam pada rentang waktu tertentu
function hitungStokDipakai($pdo, $nama_alat, $kategori, $mulai, $selesai) {
    // Hitung dari booking aktif (DISETUJUI) yang waktunya tumpang tindih
    $stmtB = $pdo->prepare("SELECT SUM(db.jumlah) as total FROM booking b JOIN detail_booking db ON b.id_booking=db.id_booking JOIN alat br ON db.id_alat=br.id_alat WHERE br.nama_alat=? AND br.id_katagori=? AND b.status='DISETUJUI' AND (b.waktu_mulai < ? AND b.waktu_selesai > ?)");
    $stmtB->execute([$nama_alat, $kategori, $selesai, $mulai]);
    $b = (int)($stmtB->fetch(PDO::FETCH_ASSOC)["total"] ?? 0);

    // Hitung dari peminjaman aktif (DISETUJUI/DIPINJAM/BERMASALAH) yang waktunya tumpang tindih
    $stmtP = $pdo->prepare("SELECT SUM(dp.jumlah) as total FROM peminjaman p JOIN detail_peminjaman dp ON p.id_peminjaman=dp.id_peminjaman JOIN alat br ON dp.id_alat=br.id_alat WHERE br.nama_alat=? AND br.id_katagori=? AND p.status IN ('DISETUJUI','DIPINJAM','BERMASALAH') AND (p.waktu_pinjam < ? AND p.waktu_kembali_rencana > ?)");
    $stmtP->execute([$nama_alat, $kategori, $selesai, $mulai]);
    $p = (int)($stmtP->fetch(PDO::FETCH_ASSOC)["total"] ?? 0);

    // Total dipakai = dari booking + dari peminjaman
    return $b + $p;
}

// ─── FUNGSI HITUNG WAKTU OTOMATIS ────────────────────────────────────────────
// Menghitung waktu mulai (sekarang) dan waktu selesai berdasarkan durasi & tipe
function hitungWaktuOtomatis($tipe, $durasi) {
    $mulai = date("Y-m-d H:i:s"); // waktu mulai = sekarang
    // Waktu selesai = sekarang + durasi jam atau hari
    $selesai = $tipe == "JAM"
        ? date("Y-m-d H:i:s", strtotime("+$durasi hour"))
        : date("Y-m-d H:i:s", strtotime("+$durasi day"));
    return [$mulai, $selesai];
}

// ─── INISIALISASI VARIABEL ────────────────────────────────────────────────────
$error         = "";
$stok_tersedia = null;
$waktu_mulai   = "";
$waktu_selesai = "";

// Ambil nilai dari POST atau gunakan default
$tipe_durasi = $_POST["tipe_durasi"] ?? "JAM";
$durasi      = max(1, (int)($_POST["durasi"] ?? 1));
$jumlah      = max(1, (int)($_POST["jumlah"] ?? 1));

// ─── PROSES: CEK STOK ────────────────────────────────────────────────────────
if (isset($_POST["cek_stok"])) {
    // Hitung waktu mulai dan selesai berdasarkan tipe dan durasi
    [$mulai, $selesai] = hitungWaktuOtomatis($tipe_durasi, $durasi);

    // Hitung stok total dan yang sedang dipakai
    $stokTotal     = hitungStokTotal($pdo, $nama_alat, $id_katagori);
    $stokDipakai   = hitungStokDipakai($pdo, $nama_alat, $id_katagori, $mulai, $selesai);

    // Stok tersedia = total dikurangi yang sedang dipakai (minimal 0)
    $stok_tersedia = max(0, $stokTotal - $stokDipakai);
    $waktu_mulai   = $mulai;
    $waktu_selesai = $selesai;
}

// ─── PROSES: AJUKAN PEMINJAMAN ───────────────────────────────────────────────
if (isset($_POST["ajukan"])) {
    // Hitung ulang waktu dan stok saat pengajuan
    [$mulai, $selesai] = hitungWaktuOtomatis($tipe_durasi, $durasi);
    $stokTotal    = hitungStokTotal($pdo, $nama_alat, $id_katagori);
    $stokDipakai  = hitungStokDipakai($pdo, $nama_alat, $id_katagori, $mulai, $selesai);
    $stokTersedia = max(0, $stokTotal - $stokDipakai);

    // Validasi stok: harus > 0 dan jumlah tidak melebihi yang tersedia
    if ($stokTersedia <= 0) {
        $error = "Stok tidak tersedia pada jadwal tersebut!";
    } elseif ($jumlah > $stokTersedia) {
        $error = "Jumlah melebihi stok tersedia! Tersedia: $stokTersedia";
    } else {
        // Buat record peminjaman baru dengan status PENDING
        // Waktu_pinjam dicatat = sekarang (akan digunakan untuk auto-expire 30 menit)
        $stmt = $pdo->prepare("INSERT INTO peminjaman (id_user, waktu_pinjam, waktu_kembali_rencana, status, tipe_durasi) VALUES (?, ?, ?, 'PENDING', ?)");
        $stmt->execute([$id_user, $mulai, $selesai, $tipe_durasi]);
        $id_peminjaman = $pdo->lastInsertId();

        // Ambil unit alat yang tersedia sebanyak jumlah yang diminta
        $stmtAlat = $pdo->prepare("SELECT id_alat FROM alat WHERE id_katagori=? AND nama_alat=? AND kondisi='BAIK' AND status='tersedia' LIMIT $jumlah");
        $stmtAlat->execute([$id_katagori, $nama_alat]);

        // Insert detail peminjaman untuk setiap unit alat yang dipilih
        foreach ($stmtAlat->fetchAll(PDO::FETCH_ASSOC) as $br) {
            $pdo->prepare("INSERT INTO detail_peminjaman (id_peminjaman, id_alat, jumlah) VALUES (?, ?, 1)")->execute([$id_peminjaman, $br["id_alat"]]);
        }

        // Catat log bahwa user mengajukan peminjaman
        $pdo->prepare("INSERT INTO log_peminjaman (id_peminjaman, aksi, dilakukan_oleh, catatan) VALUES (?, 'AJUKAN', ?, 'User mengajukan peminjaman')")->execute([$id_peminjaman, $id_user]);

        // Redirect ke halaman list peminjaman dengan pesan sukses
        header("Location: list.php?success=Pengajuan peminjaman berhasil!");
        exit;
    }
}

// ─── SETUP HALAMAN ────────────────────────────────────────────────────────────
$pageTitle    = "Ajukan Peminjaman";
$pageSubtitle = "Ajukan peminjaman alat inventaris desa";
$extraHead    = <<<HTML
<style>
.form-hero {
  background: linear-gradient(135deg, #059669 0%, #047857 55%, #064e3b 100%);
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

.tipe-tabs { display:grid; grid-template-columns:1fr 1fr; border:2px solid #e5e7eb; border-radius:var(--radius-md); overflow:hidden; margin-bottom:6px; }
.tipe-tab input { display:none; }
.tipe-tab-label { display:flex; align-items:center; justify-content:center; gap:8px; padding:12px; cursor:pointer; transition:all 0.2s; font-size:13px; font-weight:600; color:#6b7280; background:#fafafa; }
.tipe-tab input:checked + .tipe-tab-label { background:linear-gradient(135deg,#059669,#047857); color:#fff; }

.field-wrap { margin-bottom:22px; }
.field-label { display:flex; align-items:center; gap:8px; font-size:12px; font-weight:600; color:#374151; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.6px; }
.field-label-icon { width:22px; height:22px; background:#dcfce7; border-radius:6px; display:flex; align-items:center; justify-content:center; color:#059669; font-size:11px; }
.required-dot { width:6px; height:6px; background:var(--danger); border-radius:50%; margin-left:auto; }
.field-input { width:100%; padding:12px 16px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:14px; font-family:inherit; color:#111827; background:#fafafa; transition:all 0.2s; outline:none; box-sizing:border-box; }
.field-input:focus { border-color:#059669; background:#fff; box-shadow:0 0 0 4px rgba(5,150,105,0.08); }
.field-hint { font-size:11.5px; color:#9ca3af; margin-top:6px; display:flex; align-items:center; gap:4px; }
.field-grid-3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; }

/* Kotak estimasi waktu pinjam otomatis */
.waktu-otomatis { background:#fafafa; border:2px solid #e5e7eb; border-radius:var(--radius-md); padding:14px 16px; margin-bottom:22px; }
.waktu-otomatis-title { font-size:11px; font-weight:700; color:#9ca3af; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:8px; }
.waktu-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.waktu-item-label { font-size:10px; font-weight:600; color:#6b7280; text-transform:uppercase; }
.waktu-item-value { font-size:13px; font-weight:700; color:#111827; font-family:'JetBrains Mono',monospace; margin-top:2px; }

/* Panel hasil cek stok */
.stok-panel { display:none; border-radius:var(--radius-md); padding:18px; margin-bottom:20px; }
.stok-panel.show { display:block; animation:fadeIn 0.3s ease; }
.stok-panel.ok  { background:linear-gradient(135deg,#f0fdf4,#dcfce7); border:1px solid #86efac; }
.stok-panel.err { background:#fef2f2; border:1px solid #fecaca; }
.stok-big { font-size:42px; font-weight:900; font-family:'JetBrains Mono',monospace; line-height:1; }
.stok-big.ok  { color:#16a34a; }
.stok-big.err { color:#dc2626; }

.form-actions { display:flex; gap:12px; margin-top:20px; padding-top:24px; border-top:2px solid #f3f4f6; }
.btn-submit { flex:1; padding:13px 24px; background:linear-gradient(135deg,#059669,#047857); color:#fff; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:700; cursor:pointer; transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:8px; }
.btn-submit:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(5,150,105,0.35); }
.btn-cek { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; padding:11px; background:#f0fdf4; color:#059669; border:2px solid #a7f3d0; border-radius:var(--radius-md); font-size:13px; font-weight:700; cursor:pointer; transition:all 0.2s; margin-bottom:16px; }
.btn-cek:hover { background:#dcfce7; }
.btn-cancel { padding:13px 20px; background:#f3f4f6; color:#6b7280; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; transition:all 0.2s; display:flex; align-items:center; gap:7px; white-space:nowrap; }
.btn-cancel:hover { background:#e5e7eb; color:#374151; }

.alert-premium { display:flex; align-items:flex-start; gap:12px; padding:14px 18px; background:#fef2f2; border:1px solid #fecaca; border-left:4px solid var(--danger); border-radius:var(--radius-md); margin-bottom:20px; font-size:13.5px; color:#991b1b; }

@keyframes fadeIn { from{opacity:0;transform:translateY(-4px)} to{opacity:1;transform:translateY(0)} }
/* form-container di-center dengan margin auto */
.form-container { animation:slideUp 0.4s cubic-bezier(.16,1,.3,1) both; }
@keyframes slideUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
</style>
HTML;
include "../../config/layout_user_top.php";
?>

<!-- form-container di-center menggunakan margin: 0 auto agar berada di tengah area konten -->
<div class="form-container" style="max-width:600px; margin: 0 auto;">

<?php if (!empty($error)): ?>
  <!-- Tampilkan pesan error jika ada -->
  <div class="alert-premium">
    <i class="bi bi-exclamation-triangle-fill" style="font-size:16px;flex-shrink:0;margin-top:2px;"></i>
    <span><?= htmlspecialchars($error) ?></span>
  </div>
<?php endif; ?>

<div>
  <!-- Hero Header dengan info alat yang akan dipinjam -->
  <div class="form-hero">
    <div class="form-hero-badge"><i class="bi bi-box-arrow-in-right"></i> PENGAJUAN PINJAM</div>
    <div class="form-hero-icon"><i class="bi bi-hand-index-thumb-fill"></i></div>
    <h2 class="form-hero-title">Ajukan Peminjaman</h2>
    <p class="form-hero-sub">Pinjam alat inventaris desa untuk kebutuhan Anda</p>
    <!-- Pill menampilkan nama kategori dan alat yang akan dipinjam -->
    <div class="alat-pill">
      <i class="bi bi-tags" style="color:rgba(255,255,255,0.6);"></i>
      <span class="alat-pill-kat"><?= htmlspecialchars($kat['nm_katagori'] ?? '') ?></span>
      <span class="alat-pill-sep">›</span>
      <span class="alat-pill-nama"><?= htmlspecialchars($nama_alat) ?></span>
    </div>
  </div>

  <div class="form-premium">
    <form method="POST">

      <!-- Pilihan tipe durasi: Per Jam atau Per Hari -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-clock-fill"></i></span>
          Tipe Durasi Pinjam
          <span class="required-dot"></span>
        </div>
        <div class="tipe-tabs">
          <label class="tipe-tab">
            <input type="radio" name="tipe_durasi" value="JAM" <?= $tipe_durasi=='JAM'?'checked':'' ?> onchange="updateWaktu()">
            <span class="tipe-tab-label"><i class="bi bi-clock"></i> Per Jam</span>
          </label>
          <label class="tipe-tab">
            <input type="radio" name="tipe_durasi" value="HARI" <?= $tipe_durasi=='HARI'?'checked':'' ?> onchange="updateWaktu()">
            <span class="tipe-tab-label"><i class="bi bi-sun"></i> Per Hari</span>
          </label>
        </div>
      </div>

      <!-- Input Durasi & Jumlah dalam grid 3 kolom -->
      <div class="field-grid-3">
        <div class="field-wrap">
          <div class="field-label"><span class="field-label-icon"><i class="bi bi-hourglass-split"></i></span> Durasi</div>
          <input type="number" name="durasi" id="durasiInput" class="field-input"
                 min="1" value="<?= $durasi ?>" required onchange="updateWaktu()">
          <div class="field-hint"><span id="satuanHint">jam</span></div>
        </div>
        <div class="field-wrap" style="grid-column:span 2;">
          <div class="field-label"><span class="field-label-icon"><i class="bi bi-stack"></i></span> Jumlah Unit <span class="required-dot"></span></div>
          <input type="number" name="jumlah" id="jumlahInput" class="field-input"
                 min="1" value="<?= $jumlah ?>" required>
          <div class="field-hint"><i class="bi bi-info-circle"></i> Maksimal sesuai stok tersedia</div>
        </div>
      </div>

      <!-- Estimasi waktu pinjam (dihitung otomatis dari sekarang + durasi) -->
      <div class="waktu-otomatis" id="waktuOtomatis">
        <div class="waktu-otomatis-title"><i class="bi bi-clock-history"></i> Estimasi Waktu Pinjam</div>
        <div class="waktu-grid">
          <div>
            <div class="waktu-item-label">Mulai</div>
            <div class="waktu-item-value" id="waktuMulai">—</div>
          </div>
          <div>
            <div class="waktu-item-label">Selesai (Estimasi)</div>
            <div class="waktu-item-value" id="waktuSelesai">—</div>
          </div>
        </div>
        <div style="font-size:11px;color:#9ca3af;margin-top:8px;">
          <i class="bi bi-info-circle"></i> Waktu mulai dihitung dari saat pengajuan disetujui
        </div>
      </div>

      <!-- Tombol cek stok (submit form ke action cek_stok) -->
      <button type="submit" name="cek_stok" class="btn-cek">
        <i class="bi bi-search"></i> Cek Ketersediaan Stok
      </button>

      <?php if ($stok_tersedia !== null): ?>
      <!-- Tampilkan hasil cek stok dari server -->
      <div class="stok-panel <?= $stok_tersedia > 0 ? 'ok' : 'err' ?> show">
        <?php if ($stok_tersedia > 0): ?>
          <!-- Stok tersedia: tampilkan jumlah dan waktu estimasi -->
          <div style="display:flex;align-items:center;gap:16px;">
            <div class="stok-big ok"><?= $stok_tersedia ?></div>
            <div>
              <div style="font-size:15px;font-weight:700;color:#166534;">Unit Tersedia</div>
              <div style="font-size:12px;color:#16a34a;margin-top:4px;">Mulai: <code style="background:#dcfce7;padding:2px 6px;border-radius:4px;"><?= $waktu_mulai ?></code></div>
              <div style="font-size:12px;color:#16a34a;margin-top:2px;">Selesai: <code style="background:#dcfce7;padding:2px 6px;border-radius:4px;"><?= $waktu_selesai ?></code></div>
            </div>
          </div>
        <?php else: ?>
          <!-- Stok habis: tampilkan pesan error -->
          <div style="display:flex;align-items:center;gap:12px;">
            <i class="bi bi-x-circle-fill" style="font-size:32px;color:#dc2626;flex-shrink:0;"></i>
            <div>
              <div style="font-size:14px;font-weight:700;color:#991b1b;">Stok Tidak Tersedia</div>
              <div style="font-size:12px;color:#dc2626;">Semua unit sedang dipakai atau dalam proses pinjam</div>
            </div>
          </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <!-- Tombol aksi: Batal atau Ajukan -->
      <div class="form-actions">
        <a href="list.php" class="btn-cancel"><i class="bi bi-arrow-left"></i> Batal</a>
        <button type="submit" name="ajukan" class="btn-submit">
          <i class="bi bi-send-fill"></i> Ajukan Peminjaman
        </button>
      </div>
    </form>
  </div>
</div>
</div>

<script>
// ─── Update estimasi waktu pinjam secara real-time ────────────────────────────
function updateWaktu() {
  const tipe   = document.querySelector('input[name=tipe_durasi]:checked')?.value || 'JAM';
  const durasi = parseInt(document.getElementById('durasiInput').value) || 1;

  // Update satuan hint sesuai tipe yang dipilih
  document.getElementById('satuanHint').textContent = tipe === 'JAM' ? 'jam' : 'hari';

  // Hitung estimasi waktu dari sekarang
  const now     = new Date();
  const selesai = new Date(now);
  if (tipe === 'JAM') selesai.setHours(selesai.getHours() + durasi);
  else selesai.setDate(selesai.getDate() + durasi);

  // Format tanggal ke format Indonesia
  const fmt = d => d.toLocaleDateString('id-ID', {day:'2-digit',month:'short',year:'numeric'})
                  + ' ' + d.toLocaleTimeString('id-ID', {hour:'2-digit',minute:'2-digit'});

  document.getElementById('waktuMulai').textContent  = fmt(now);
  document.getElementById('waktuSelesai').textContent = fmt(selesai);
}

// Inisialisasi tampilan waktu saat halaman pertama dimuat
updateWaktu();

// Update setiap kali durasi berubah
document.getElementById('durasiInput').addEventListener('input', updateWaktu);
</script>

<?php include "../../config/layout_bottom.php"; ?>
