<?php
// admin/alat/tambah.php
// Halaman untuk menambahkan alat baru ke inventaris desa
// Alat dibuat per unit sesuai jumlah yang diinput admin
// Hanya bisa diakses oleh role ADMIN

require_once "../../config/auth_check.php";
requireRole("ADMIN"); // Pastikan yang mengakses adalah ADMIN

// Ambil semua kategori yang tersedia untuk dropdown pilihan
$kategori = $pdo->query("SELECT * FROM katagori ORDER BY nm_katagori ASC")->fetchAll(PDO::FETCH_ASSOC);
$error = "";

// ─── PROSES FORM SIMPAN ───────────────────────────────────────────────────────
if (isset($_POST["simpan"])) {
    // Ambil input dari form
    $id_katagori  = $_POST["id_katagori"];
    $nama_alat  = trim($_POST["nama_alat"]);
    $harga_alat = trim($_POST["harga_alat"]);
    $jumlah       = intval($_POST["jumlah"]);

    // Validasi: semua field harus diisi dan jumlah minimal 1
    if ($id_katagori == "" || $nama_alat == "" || $harga_alat == "" || $jumlah <= 0) {
        $error = "Semua data wajib diisi dan jumlah minimal 1.";
    } else {
        try {
            // Mulai transaksi database agar semua unit tersimpan atau gagal bersama
            $pdo->beginTransaction();

            // Buat record alat sebanyak $jumlah unit dengan kondisi BAIK dan status tersedia
            for ($i = 0; $i < $jumlah; $i++) {
                $insert = $pdo->prepare("INSERT INTO alat (id_katagori, nama_alat, harga_alat, kondisi, status) VALUES (?, ?, ?, 'BAIK', 'tersedia')");
                $insert->execute([$id_katagori, $nama_alat, $harga_alat]);
            }

            // Commit transaksi jika semua insert berhasil
            $pdo->commit();
            $_SESSION["flash"] = "Alat berhasil ditambahkan sebanyak $jumlah unit.";
            header("Location: list.php");
            exit;
        } catch (Exception $e) {
            // Rollback jika ada error agar tidak ada data yang setengah tersimpan
            $pdo->rollBack();
            $error = "Gagal menambah alat: " . $e->getMessage();
        }
    }
}

// ─── SETUP HALAMAN ────────────────────────────────────────────────────────────
$pageTitle    = "Tambah Alat";
$pageSubtitle = "Input alat inventaris baru";
$extraHead    = <<<HTML
<style>
.form-hero {
  background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 55%, #2e1065 100%);
  border-radius: var(--radius-xl) var(--radius-xl) 0 0;
  padding: 32px 32px 40px;
  position: relative; overflow: hidden;
}
.form-hero::before {
  content:''; position:absolute; top:-40px; right:-40px;
  width:200px; height:200px; border-radius:50%;
  background:rgba(255,255,255,0.07);
}
.form-hero::after {
  content:''; position:absolute; bottom:-30px; left:30px;
  width:120px; height:120px; border-radius:50%;
  background:rgba(255,255,255,0.04);
}
.form-hero-badge {
  display:inline-flex; align-items:center; gap:6px;
  background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2);
  border-radius:var(--radius-full); padding:4px 12px;
  font-size:11px; font-weight:600; color:rgba(255,255,255,0.85);
  margin-bottom:14px; letter-spacing:0.5px; position:relative; z-index:1;
}
.form-hero-icon {
  width:64px; height:64px; background:rgba(255,255,255,0.15);
  border-radius:var(--radius-lg); display:flex; align-items:center; justify-content:center;
  font-size:28px; margin-bottom:16px;
  backdrop-filter:blur(8px); border:1px solid rgba(255,255,255,0.2);
  position:relative; z-index:1;
}
.form-hero-title { font-size:22px; font-weight:700; color:#fff; margin:0 0 4px; position:relative; z-index:1; }
.form-hero-sub { font-size:13px; color:rgba(255,255,255,0.7); margin:0; position:relative; z-index:1; }

.form-premium {
  background:#fff; border-radius:0 0 var(--radius-xl) var(--radius-xl);
  padding:32px; box-shadow:var(--shadow-xl);
}

.field-wrap { margin-bottom:22px; }
.field-label {
  display:flex; align-items:center; gap:8px;
  font-size:12px; font-weight:600; color:#374151;
  margin-bottom:8px; text-transform:uppercase; letter-spacing:0.6px;
}
.field-label-icon {
  width:22px; height:22px; background:#ede9fe; border-radius:6px;
  display:flex; align-items:center; justify-content:center; color:#7c3aed; font-size:11px;
}
.required-dot { width:6px; height:6px; background:var(--danger); border-radius:50%; margin-left:auto; }
.field-input {
  width:100%; padding:12px 16px;
  border:2px solid #e5e7eb; border-radius:var(--radius-md);
  font-size:14px; font-family:inherit; color:#111827;
  background:#fafafa; transition:all 0.2s; outline:none; box-sizing:border-box;
}
.field-input:focus { border-color:#7c3aed; background:#fff; box-shadow:0 0 0 4px rgba(124,58,237,0.08); }
.field-input::placeholder { color:#9ca3af; }
.field-hint { font-size:11.5px; color:#9ca3af; margin-top:6px; display:flex; align-items:center; gap:4px; }
.field-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:16px; }

/* Preview unit yang akan dibuat */
.unit-preview {
  display:none;
  background:linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);
  border:1px solid #c4b5fd;
  border-radius:var(--radius-md);
  padding:16px 20px;
  margin-bottom:20px;
  animation:fadeIn 0.3s ease;
}
.unit-preview.show { display:block; }
.unit-preview-title { font-size:11px; font-weight:700; color:#7c3aed; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:10px; }
.unit-bubbles { display:flex; flex-wrap:wrap; gap:6px; }
.unit-bubble {
  display:flex; align-items:center; gap:5px;
  background:#fff; border:1px solid #ddd6fe;
  border-radius:var(--radius-full); padding:4px 10px;
  font-size:12px; font-weight:600; color:#5b21b6;
  animation:popIn 0.15s ease both;
}
@keyframes popIn { from{transform:scale(0.7);opacity:0} to{transform:scale(1);opacity:1} }
@keyframes fadeIn { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:translateY(0)} }

/* Wrapper input harga dengan prefix "Rp" */
.price-input-wrap { position:relative; }
.price-prefix {
  position:absolute; left:14px; top:50%; transform:translateY(-50%);
  font-size:13px; font-weight:600; color:#6b7280;
  pointer-events:none;
}
.price-input { padding-left:44px !important; }
.price-formatted {
  font-size:12px; color:#7c3aed; margin-top:6px; font-weight:600;
  min-height:18px;
}

.form-actions {
  display:flex; gap:12px; margin-top:28px;
  padding-top:24px; border-top:2px solid #f3f4f6;
}
.btn-submit {
  flex:1; padding:13px 24px;
  background:linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%);
  color:#fff; border:none; border-radius:var(--radius-md);
  font-size:14px; font-weight:700; cursor:pointer;
  transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:8px;
}
.btn-submit:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(124,58,237,0.35); }
.btn-cancel {
  padding:13px 20px; background:#f3f4f6; color:#6b7280;
  border:none; border-radius:var(--radius-md); font-size:14px;
  font-weight:600; cursor:pointer; text-decoration:none;
  transition:all 0.2s; display:flex; align-items:center; gap:7px; white-space:nowrap;
}
.btn-cancel:hover { background:#e5e7eb; color:#374151; }

.alert-premium {
  display:flex; align-items:flex-start; gap:12px;
  padding:14px 18px; background:#fef2f2;
  border:1px solid #fecaca; border-left:4px solid var(--danger);
  border-radius:var(--radius-md); margin-bottom:20px;
  font-size:13.5px; color:#991b1b;
}

/* form-container di-center dengan margin auto */
.form-container { animation:slideUp 0.4s cubic-bezier(.16,1,.3,1) both; }
@keyframes slideUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
</style>
HTML;
include "../../config/layout_admin_top.php";
?>

<!-- form-container di-center menggunakan margin: 0 auto agar berada di tengah area konten -->
<div class="form-container" style="max-width:640px; margin: 0 auto;">

<?php if ($error != ""): ?>
  <!-- Tampilkan pesan error jika ada -->
  <div class="alert-premium">
    <i class="bi bi-exclamation-triangle-fill" style="font-size:16px;flex-shrink:0;margin-top:2px;"></i>
    <span><?= htmlspecialchars($error) ?></span>
  </div>
<?php endif; ?>

<div>
  <!-- Hero Header -->
  <div class="form-hero">
    <div class="form-hero-badge"><i class="bi bi-box-seam-fill"></i> INVENTARIS ALAT</div>
    <div class="form-hero-icon"><i class="bi bi-plus-square-fill"></i></div>
    <h2 class="form-hero-title">Tambah Alat Baru</h2>
    <p class="form-hero-sub">Alat akan otomatis dibuat per unit sesuai jumlah yang diisi</p>
  </div>

  <div class="form-premium">
    <form method="POST">

      <!-- Dropdown Kategori Alat -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-tags-fill"></i></span>
          Kategori Alat
          <span class="required-dot"></span>
        </div>
        <select name="id_katagori" class="field-input" required>
          <option value="">— Pilih kategori —</option>
          <?php foreach ($kategori as $k): ?>
            <!-- Pertahankan pilihan sebelumnya jika form di-submit dan ada error -->
            <option value="<?= $k['id_katagori'] ?>"
              <?= ($_POST['id_katagori'] ?? '') == $k['id_katagori'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($k['nm_katagori'] ?? $k['nama_katagori'] ?? 'Kategori #'.$k['id_katagori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Input Nama Alat -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-box-fill"></i></span>
          Nama Alat
          <span class="required-dot"></span>
        </div>
        <input type="text" name="nama_alat" id="namaAlat" class="field-input"
               placeholder="Contoh: Tenda Pesta, Kursi Plastik..."
               value="<?= htmlspecialchars($_POST['nama_alat'] ?? '') ?>" required>
      </div>

      <!-- Input Harga & Jumlah Unit dalam grid 2 kolom -->
      <div class="field-grid-2">
        <div class="field-wrap">
          <div class="field-label">
            <span class="field-label-icon"><i class="bi bi-currency-dollar"></i></span>
            Harga per Unit
            <span class="required-dot"></span>
          </div>
          <div class="price-input-wrap">
            <span class="price-prefix">Rp</span>
            <input type="number" name="harga_alat" id="hargaInput" class="field-input price-input"
                   placeholder="50000" min="0"
                   value="<?= htmlspecialchars($_POST['harga_alat'] ?? '') ?>" required>
          </div>
          <!-- Tampilkan format rupiah yang mudah dibaca -->
          <div class="price-formatted" id="hargaFormatted"></div>
        </div>

        <div class="field-wrap">
          <div class="field-label">
            <span class="field-label-icon"><i class="bi bi-stack"></i></span>
            Jumlah Unit
            <span class="required-dot"></span>
          </div>
          <input type="number" name="jumlah" id="jumlahInput" class="field-input"
                 placeholder="1" min="1" max="999"
                 value="<?= htmlspecialchars($_POST['jumlah'] ?? '') ?>" required>
          <div class="field-hint"><i class="bi bi-info-circle"></i> Akan dibuat sebanyak ini unit</div>
        </div>
      </div>

      <!-- Preview unit yang akan dibuat (muncul dinamis via JS) -->
      <div class="unit-preview" id="unitPreview">
        <div class="unit-preview-title"><i class="bi bi-eye"></i> Preview unit yang akan dibuat</div>
        <div class="unit-bubbles" id="unitBubbles"></div>
      </div>

      <!-- Tombol aksi -->
      <div class="form-actions">
        <a href="list.php" class="btn-cancel"><i class="bi bi-arrow-left"></i> Kembali</a>
        <button type="submit" name="simpan" class="btn-submit" id="btnSubmit">
          <i class="bi bi-save-fill"></i> Simpan Alat
        </button>
      </div>
    </form>
  </div>
</div>
</div>

<script>
// Referensi elemen DOM
const hargaInput     = document.getElementById('hargaInput');
const hargaFormatted = document.getElementById('hargaFormatted');
const jumlahInput    = document.getElementById('jumlahInput');
const namaAlat     = document.getElementById('namaAlat');
const unitPreview    = document.getElementById('unitPreview');
const unitBubbles    = document.getElementById('unitBubbles');
const btnSubmit      = document.getElementById('btnSubmit');

// ─── Format angka ke format Rupiah ───────────────────────────────────────────
function formatRupiah(n) {
  return 'Rp ' + Number(n).toLocaleString('id-ID');
}

// Update tampilan harga format saat input berubah
hargaInput.addEventListener('input', () => {
  const v = parseInt(hargaInput.value);
  hargaFormatted.textContent = !isNaN(v) && v > 0 ? '≈ ' + formatRupiah(v) : '';
  updatePreview();
});

// Update preview saat jumlah atau nama alat berubah
jumlahInput.addEventListener('input', updatePreview);
namaAlat.addEventListener('input', updatePreview);

// ─── Update preview bubble unit alat ───────────────────────────────────────
function updatePreview() {
  const jml  = parseInt(jumlahInput.value) || 0;
  const nama = namaAlat.value.trim() || 'Alat';
  const MAX_SHOW = 10; // Maksimal bubble yang ditampilkan

  if (jml > 0 && jml <= 100) {
    unitPreview.classList.add('show');
    unitBubbles.innerHTML = '';

    const show = Math.min(jml, MAX_SHOW);
    for (let i = 1; i <= show; i++) {
      const b = document.createElement('div');
      b.className = 'unit-bubble';
      b.style.animationDelay = (i * 0.03) + 's'; // animasi berurutan
      b.innerHTML = `<i class="bi bi-box2-fill" style="font-size:10px;"></i> ${nama} #${i}`;
      unitBubbles.appendChild(b);
    }

    // Jika lebih dari MAX_SHOW, tampilkan sisa dalam bubble "..."
    if (jml > MAX_SHOW) {
      const b = document.createElement('div');
      b.className = 'unit-bubble';
      b.style.background = '#f5f3ff';
      b.innerHTML = `<i class="bi bi-three-dots"></i> +${jml - MAX_SHOW} unit lainnya`;
      unitBubbles.appendChild(b);
    }

    // Update teks tombol submit dengan jumlah unit
    btnSubmit.innerHTML = `<i class="bi bi-save-fill"></i> Simpan ${jml} Unit Alat`;
  } else {
    unitPreview.classList.remove('show');
    btnSubmit.innerHTML = `<i class="bi bi-save-fill"></i> Simpan Alat`;
  }
}

// Inisialisasi preview saat halaman pertama dimuat
updatePreview();
</script>

<?php include "../../config/layout_bottom.php"; ?>
