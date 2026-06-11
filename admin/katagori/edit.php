<?php
// admin/katagori/edit.php
// Halaman untuk mengedit nama kategori alat yang sudah ada
// Hanya bisa diakses oleh role ADMIN

require_once "../../config/auth_check.php";
requireRole("ADMIN"); // Pastikan yang mengakses adalah ADMIN

// ─── AMBIL ID DARI URL ────────────────────────────────────────────────────────
$id = intval($_GET["id"] ?? 0);
if ($id <= 0) { header("Location: list.php"); exit; }

// ─── AMBIL DATA KATEGORI BERDASARKAN ID ──────────────────────────────────────
$katagori = $pdo->prepare("SELECT * FROM katagori WHERE id_katagori = ?");
$katagori->execute([$id]);
$data = $katagori->fetch(PDO::FETCH_ASSOC);

// Jika kategori tidak ditemukan, redirect
if (!$data) { header("Location: list.php"); exit; }

$error = "";

// ─── PROSES FORM SIMPAN ───────────────────────────────────────────────────────
if (isset($_POST["simpan"])) {
    // Bersihkan spasi di awal/akhir nama kategori
    $nm_katagori = trim($_POST["nm_katagori"]);

    // Validasi: nama kategori wajib diisi
    if ($nm_katagori == "") {
        $error = "Nama kategori wajib diisi.";
    } else {
        // Cek duplikat: nama tidak boleh sama dengan kategori lain (kecuali diri sendiri)
        $cek = $pdo->prepare("SELECT COUNT(*) FROM katagori WHERE nm_katagori = ? AND id_katagori != ?");
        $cek->execute([$nm_katagori, $id]);

        if ($cek->fetchColumn() > 0) {
            $error = "Nama kategori sudah digunakan kategori lain.";
        } else {
            // Update nama kategori di database
            $update = $pdo->prepare("UPDATE katagori SET nm_katagori = ? WHERE id_katagori = ?");
            $update->execute([$nm_katagori, $id]);

            // Set flash dan redirect ke list
            $_SESSION["flash"] = "Kategori berhasil diperbarui menjadi <strong>" . htmlspecialchars($nm_katagori) . "</strong>.";
            header("Location: list.php");
            exit;
        }
    }
} else {
    // Pre-fill form dengan nilai dari database saat pertama kali halaman dibuka
    $_POST["nm_katagori"] = $data["nm_katagori"];
}

// ─── SETUP HALAMAN ────────────────────────────────────────────────────────────
$pageTitle    = "Edit Kategori";
$pageSubtitle = "Ubah nama kategori alat";
$extraHead    = <<<HTML
<style>
.form-hero {
  background: linear-gradient(135deg, #ea580c 0%, #c2410c 55%, #7c2d12 100%);
  border-radius: var(--radius-xl) var(--radius-xl) 0 0;
  padding: 32px 32px 40px;
  position: relative; overflow: hidden;
}
.form-hero::before { content:''; position:absolute; top:-40px; right:-40px; width:200px; height:200px; border-radius:50%; background:rgba(255,255,255,0.07); }
.form-hero::after  { content:''; position:absolute; bottom:-30px; left:30px; width:120px; height:120px; border-radius:50%; background:rgba(255,255,255,0.04); }
.form-hero-badge { display:inline-flex; align-items:center; gap:6px; background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); border-radius:var(--radius-full); padding:4px 12px; font-size:11px; font-weight:600; color:rgba(255,255,255,0.85); margin-bottom:14px; letter-spacing:0.5px; position:relative; z-index:1; }
.form-hero-icon { width:64px; height:64px; background:rgba(255,255,255,0.15); border-radius:var(--radius-lg); display:flex; align-items:center; justify-content:center; font-size:28px; margin-bottom:16px; backdrop-filter:blur(8px); border:1px solid rgba(255,255,255,0.2); position:relative; z-index:1; }
.form-hero-title { font-size:22px; font-weight:700; color:#fff; margin:0 0 4px; position:relative; z-index:1; }
.form-hero-sub   { font-size:13px; color:rgba(255,255,255,0.7); margin:0; position:relative; z-index:1; }
.kat-chip { display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.25); border-radius:var(--radius-full); padding:8px 14px; margin-top:14px; position:relative; z-index:1; }
.kat-chip-name { font-size:13px; font-weight:700; color:#fff; }

.form-premium { background:#fff; border-radius:0 0 var(--radius-xl) var(--radius-xl); padding:32px; box-shadow:var(--shadow-xl); }
.field-wrap { margin-bottom:22px; }
.field-label { display:flex; align-items:center; gap:8px; font-size:12px; font-weight:600; color:#374151; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.6px; }
.field-label-icon { width:22px; height:22px; background:#ffedd5; border-radius:6px; display:flex; align-items:center; justify-content:center; color:#ea580c; font-size:11px; }
.required-dot { width:6px; height:6px; background:var(--danger); border-radius:50%; margin-left:auto; }
.field-input { width:100%; padding:12px 16px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:14px; font-family:inherit; color:#111827; background:#fafafa; transition:all 0.2s; outline:none; box-sizing:border-box; }
.field-input:focus { border-color:#ea580c; background:#fff; box-shadow:0 0 0 4px rgba(234,88,12,0.08); }
.field-input::placeholder { color:#9ca3af; }
.field-hint { font-size:11.5px; color:#9ca3af; margin-top:6px; display:flex; align-items:center; gap:4px; }

/* Preview real-time nama kategori baru */
.preview-box { background:#fff7ed; border:1px solid #fed7aa; border-radius:var(--radius-md); padding:14px 16px; margin-top:10px; display:none; animation:fadeIn 0.2s ease; }
.preview-box.show { display:flex; align-items:center; gap:10px; }
.preview-label { font-size:11px; font-weight:600; color:#9a3412; text-transform:uppercase; letter-spacing:0.4px; }
.preview-value { font-size:14px; font-weight:700; color:#7c2d12; }
@keyframes fadeIn { from{opacity:0;transform:translateY(-4px)} to{opacity:1;transform:translateY(0)} }

.form-actions { display:flex; gap:12px; margin-top:28px; padding-top:24px; border-top:2px solid #f3f4f6; }
.btn-submit { flex:1; padding:13px 24px; background:linear-gradient(135deg,#ea580c,#c2410c); color:#fff; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:700; cursor:pointer; transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:8px; }
.btn-submit:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(234,88,12,0.35); }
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
<div class="form-container" style="max-width:520px; margin:0 auto;">

<?php if ($error != ""): ?>
  <!-- Tampilkan pesan error validasi -->
  <div class="alert-premium">
    <i class="bi bi-exclamation-triangle-fill" style="font-size:16px;flex-shrink:0;margin-top:2px;"></i>
    <span><?= htmlspecialchars($error) ?></span>
  </div>
<?php endif; ?>

<div>
  <!-- Hero Header dengan chip nama kategori yang sedang diedit -->
  <div class="form-hero">
    <div class="form-hero-badge"><i class="bi bi-pencil-fill"></i> EDIT KATEGORI</div>
    <div class="form-hero-icon"><i class="bi bi-tags-fill"></i></div>
    <h2 class="form-hero-title">Edit Kategori</h2>
    <p class="form-hero-sub">Mengubah nama kategori alat inventaris</p>
    <!-- Chip menampilkan nama kategori asli sebelum diedit -->
    <div class="kat-chip">
      <i class="bi bi-tag-fill" style="color:rgba(255,255,255,0.7);"></i>
      <span class="kat-chip-name"><?= htmlspecialchars($data['nm_katagori']) ?></span>
    </div>
  </div>

  <div class="form-premium">
    <form method="POST">

      <!-- Input nama kategori baru -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-tag-fill"></i></span>
          Nama Kategori Baru
          <span class="required-dot"></span>
        </div>
        <input type="text" name="nm_katagori" id="namaKat" class="field-input"
               value="<?= htmlspecialchars($_POST['nm_katagori'] ?? '') ?>"
               placeholder="Masukkan nama kategori..." required autofocus>
        <div class="field-hint"><i class="bi bi-info-circle"></i> Nama harus unik dan belum digunakan kategori lain</div>

        <!-- Preview real-time nama baru yang akan disimpan -->
        <div class="preview-box" id="previewBox">
          <i class="bi bi-arrow-right-circle-fill" style="color:#ea580c;font-size:16px;flex-shrink:0;"></i>
          <div>
            <div class="preview-label">Nama Baru</div>
            <div class="preview-value" id="previewValue">—</div>
          </div>
        </div>
      </div>

      <!-- Tombol aksi -->
      <div class="form-actions">
        <a href="list.php" class="btn-cancel"><i class="bi bi-arrow-left"></i> Batal</a>
        <button type="submit" name="simpan" class="btn-submit">
          <i class="bi bi-check-circle-fill"></i> Simpan Perubahan
        </button>
      </div>
    </form>
  </div>
</div>
</div>

<script>
// ─── Preview nama kategori baru secara real-time ──────────────────────────────
const namaKat    = document.getElementById('namaKat');
const previewBox = document.getElementById('previewBox');
const prevVal    = document.getElementById('previewValue');

function updatePreview() {
  const val = namaKat.value.trim();
  if (val.length > 0) {
    previewBox.classList.add('show');
    prevVal.textContent = val;
  } else {
    previewBox.classList.remove('show');
  }
}

namaKat.addEventListener('input', updatePreview);
// Inisialisasi preview dengan nilai awal dari database
updatePreview();
</script>

<?php include "../../config/layout_bottom.php"; ?>
