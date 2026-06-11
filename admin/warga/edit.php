<?php
// admin/warga/edit.php
// Halaman untuk mengedit data warga yang sudah terdaftar (NIK, nama, alamat, no hp)
// Hanya bisa diakses oleh role ADMIN

require_once "../../config/auth_check.php";
requireRole("ADMIN"); // Pastikan yang mengakses adalah ADMIN

// ─── AMBIL ID DARI URL ────────────────────────────────────────────────────────
$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: list.php");
    exit;
}

// ─── AMBIL DATA WARGA BERDASARKAN ID ─────────────────────────────────────────
$stmt = $pdo->prepare("SELECT * FROM warga WHERE id_warga = ?");
$stmt->execute([$id]);
$warga = $stmt->fetch(PDO::FETCH_ASSOC);

// Jika warga tidak ditemukan, redirect dengan flash
if (!$warga) {
    $_SESSION['flash'] = "Data warga tidak ditemukan!";
    header("Location: list.php");
    exit;
}

$error = "";

// ─── PROSES FORM UPDATE ───────────────────────────────────────────────────────
if (isset($_POST['update'])) {
    // Ambil dan bersihkan input form
    $nik    = trim($_POST['nik']);
    $nama   = trim($_POST['nama']);
    $alamat = trim($_POST['alamat']);
    $no_hp  = trim($_POST['no_hp']);

    // Validasi: NIK dan Nama wajib diisi
    if ($nik == "" || $nama == "") {
        $error = "NIK dan Nama wajib diisi!";
    } else {
        // Cek apakah NIK dipakai warga lain (kecuali diri sendiri)
        $cek = $pdo->prepare("SELECT * FROM warga WHERE nik = ? AND id_warga != ?");
        $cek->execute([$nik, $id]);

        if ($cek->rowCount() > 0) {
            $error = "NIK sudah dipakai warga lain!";
        } else {
            // Update data warga ke database
            $stmt = $pdo->prepare("
                UPDATE warga
                SET nik = ?, nama = ?, alamat = ?, no_hp = ?
                WHERE id_warga = ?
            ");
            $stmt->execute([$nik, $nama, $alamat, $no_hp, $id]);

            // Set flash dan redirect ke list
            $_SESSION['flash'] = "Data warga berhasil diperbarui.";
            header("Location: list.php");
            exit;
        }
    }
}

// ─── SETUP HALAMAN ────────────────────────────────────────────────────────────
$pageTitle    = "Edit Warga";
$pageSubtitle = "Perbarui data warga #" . (int)$id;
$extraHead    = <<<HTML
<style>
.form-hero {
  background: linear-gradient(135deg, #0284c7 0%, #0369a1 55%, #1e3a5f 100%);
  border-radius: var(--radius-xl) var(--radius-xl) 0 0;
  padding: 32px 32px 40px;
  position: relative; overflow: hidden;
}
.form-hero::before { content:''; position:absolute; top:-50px; right:-50px; width:220px; height:220px; border-radius:50%; background:rgba(255,255,255,0.06); }
.form-hero::after  { content:''; position:absolute; bottom:-20px; left:20px; width:100px; height:100px; border-radius:50%; background:rgba(255,255,255,0.04); }
.form-hero-badge { display:inline-flex; align-items:center; gap:6px; background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); border-radius:var(--radius-full); padding:4px 12px; font-size:11px; font-weight:600; color:rgba(255,255,255,0.85); margin-bottom:14px; letter-spacing:0.5px; position:relative; z-index:1; }
.form-hero-icon { width:64px; height:64px; background:rgba(255,255,255,0.15); border-radius:var(--radius-lg); display:flex; align-items:center; justify-content:center; font-size:28px; margin-bottom:16px; backdrop-filter:blur(8px); border:1px solid rgba(255,255,255,0.2); position:relative; z-index:1; }
.form-hero-title { font-size:22px; font-weight:700; color:#fff; margin:0 0 4px; position:relative; z-index:1; }
.form-hero-sub   { font-size:13px; color:rgba(255,255,255,0.7); margin:0; position:relative; z-index:1; }
.warga-chip { display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.25); border-radius:var(--radius-full); padding:8px 14px; margin-top:14px; position:relative; z-index:1; }
.warga-chip-name { font-size:13px; font-weight:700; color:#fff; }
.warga-chip-nik  { font-size:11px; color:rgba(255,255,255,0.6); font-family:'JetBrains Mono',monospace; }

.form-premium { background:#fff; border-radius:0 0 var(--radius-xl) var(--radius-xl); padding:32px; box-shadow:var(--shadow-xl); }

.field-wrap { margin-bottom:22px; }
.field-label { display:flex; align-items:center; gap:8px; font-size:12px; font-weight:600; color:#374151; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.6px; }
.field-label-icon { width:22px; height:22px; background:#e0f2fe; border-radius:6px; display:flex; align-items:center; justify-content:center; color:#0284c7; font-size:11px; }
.required-dot { width:6px; height:6px; background:var(--danger); border-radius:50%; margin-left:auto; }
.field-input { width:100%; padding:12px 16px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:14px; font-family:inherit; color:#111827; background:#fafafa; transition:all 0.2s; outline:none; box-sizing:border-box; }
.field-input:focus { border-color:#0284c7; background:#fff; box-shadow:0 0 0 4px rgba(2,132,199,0.08); }
.field-input::placeholder { color:#9ca3af; }
.field-hint { font-size:11.5px; color:#9ca3af; margin-top:6px; display:flex; align-items:center; gap:4px; }
.nik-input { font-family:'JetBrains Mono',monospace; letter-spacing:1px; font-size:15px; }
.char-counter { display:flex; justify-content:space-between; font-size:11px; color:#9ca3af; margin-top:4px; }

.form-actions { display:flex; gap:12px; margin-top:28px; padding-top:24px; border-top:2px solid #f3f4f6; }
.btn-submit { flex:1; padding:13px 24px; background:linear-gradient(135deg,#0284c7,#0369a1); color:#fff; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:700; cursor:pointer; transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:8px; }
.btn-submit:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(2,132,199,0.35); }
.btn-cancel { padding:13px 20px; background:#f3f4f6; color:#6b7280; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; transition:all 0.2s; display:flex; align-items:center; gap:7px; white-space:nowrap; }
.btn-cancel:hover { background:#e5e7eb; color:#374151; }
.alert-premium { display:flex; align-items:flex-start; gap:12px; padding:14px 18px; background:#fef2f2; border:1px solid #fecaca; border-left:4px solid var(--danger); border-radius:var(--radius-md); margin-bottom:20px; font-size:13.5px; color:#991b1b; }
.form-container { animation:slideUp 0.4s cubic-bezier(.16,1,.3,1) both; }
@keyframes slideUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
</style>
HTML;
include "../../config/layout_admin_top.php";
?>

<!-- form-container di-center menggunakan margin: 0 auto -->
<div class="form-container" style="max-width:620px; margin:0 auto;">

<?php if ($error != ""): ?>
  <!-- Tampilkan pesan error validasi -->
  <div class="alert-premium">
    <i class="bi bi-exclamation-triangle-fill" style="font-size:16px;flex-shrink:0;margin-top:2px;"></i>
    <span><?= htmlspecialchars($error) ?></span>
  </div>
<?php endif; ?>

<div>
  <!-- Hero Header dengan chip info warga yang sedang diedit -->
  <div class="form-hero">
    <div class="form-hero-badge"><i class="bi bi-pencil-fill"></i> EDIT DATA WARGA</div>
    <div class="form-hero-icon"><i class="bi bi-person-vcard-fill"></i></div>
    <h2 class="form-hero-title">Edit Data Warga</h2>
    <p class="form-hero-sub">Perbarui informasi kependudukan warga desa</p>
    <!-- Chip menampilkan nama dan NIK warga saat ini -->
    <div class="warga-chip">
      <i class="bi bi-person-badge" style="color:rgba(255,255,255,0.7);"></i>
      <div>
        <div class="warga-chip-name"><?= htmlspecialchars($warga['nama']) ?></div>
        <div class="warga-chip-nik">NIK: <?= htmlspecialchars($warga['nik']) ?></div>
      </div>
    </div>
  </div>

  <div class="form-premium">
    <form method="POST" id="formWarga">

      <!-- Input NIK (harus 16 digit, unik) -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-card-text"></i></span>
          NIK
          <span class="required-dot"></span>
        </div>
        <input type="text" name="nik" id="nikInput" class="field-input nik-input"
               placeholder="16 digit NIK" maxlength="16"
               value="<?= htmlspecialchars($_POST['nik'] ?? $warga['nik']) ?>" required>
        <div class="char-counter">
          <span class="field-hint" style="margin:0;"><i class="bi bi-info-circle"></i> 16 digit sesuai KTP</span>
          <span id="nikCount"><?= strlen($warga['nik']) ?> / 16</span>
        </div>
      </div>

      <!-- Input Nama Lengkap -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-person-fill"></i></span>
          Nama Lengkap
          <span class="required-dot"></span>
        </div>
        <input type="text" name="nama" class="field-input"
               placeholder="Nama sesuai KTP"
               value="<?= htmlspecialchars($_POST['nama'] ?? $warga['nama']) ?>" required>
      </div>

      <!-- Input Alamat (opsional) -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-geo-alt-fill"></i></span>
          Alamat Lengkap
        </div>
        <textarea name="alamat" class="field-input" rows="3"
                  placeholder="Jl. ... Rt/Rw ... Desa/Kel ..."
                  style="resize:vertical;line-height:1.6;"><?= htmlspecialchars($_POST['alamat'] ?? $warga['alamat']) ?></textarea>
      </div>

      <!-- Input No HP (opsional) -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-phone-fill"></i></span>
          Nomor HP / WhatsApp
        </div>
        <input type="text" name="no_hp" class="field-input"
               placeholder="Contoh: 081234567890"
               value="<?= htmlspecialchars($_POST['no_hp'] ?? $warga['no_hp']) ?>">
        <div class="field-hint"><i class="bi bi-whatsapp"></i> Digunakan untuk notifikasi peminjaman</div>
      </div>

      <!-- Tombol aksi -->
      <div class="form-actions">
        <a href="list.php" class="btn-cancel"><i class="bi bi-arrow-left"></i> Batal</a>
        <button type="submit" name="update" class="btn-submit">
          <i class="bi bi-save-fill"></i> Simpan Perubahan
        </button>
      </div>
    </form>
  </div>
</div>
</div>

<script>
// ─── Counter karakter NIK ─────────────────────────────────────────────────────
const nikInput = document.getElementById('nikInput');
const nikCount = document.getElementById('nikCount');

nikInput.addEventListener('input', () => {
  // Hapus karakter non-angka dari input NIK
  nikInput.value = nikInput.value.replace(/\D/g, '');
  nikCount.textContent = nikInput.value.length + ' / 16';
  // Warna hijau jika sudah 16 digit (valid), abu-abu jika belum
  nikCount.style.color = nikInput.value.length === 16 ? '#16a34a' : '#9ca3af';
});
// Inisialisasi counter dengan nilai awal
nikCount.style.color = nikInput.value.length === 16 ? '#16a34a' : '#9ca3af';
</script>

<?php include "../../config/layout_bottom.php"; ?>
