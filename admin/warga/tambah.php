<?php
// admin/warga/tambah.php
// Halaman untuk mendaftarkan data warga baru ke sistem
// Hanya bisa diakses oleh role ADMIN

require_once "../../config/auth_check.php";
requireRole("ADMIN"); // Pastikan yang mengakses adalah ADMIN

$error = "";

// ─── PROSES FORM SIMPAN ───────────────────────────────────────────────────────
if (isset($_POST['simpan'])) {
    // Ambil dan bersihkan input dari form
    $nik    = trim($_POST['nik']);
    $nama   = trim($_POST['nama']);
    $alamat = trim($_POST['alamat']);
    $no_hp  = trim($_POST['no_hp']);

    // Validasi: NIK dan Nama wajib diisi (alamat dan no_hp opsional)
    if ($nik == "" || $nama == "") {
        $error = "NIK dan Nama wajib diisi!";
    } else {
        // Cek apakah NIK sudah terdaftar di database (NIK harus unik)
        $cek = $pdo->prepare("SELECT * FROM warga WHERE nik = ?");
        $cek->execute([$nik]);

        if ($cek->rowCount() > 0) {
            // NIK sudah ada, tolak pendaftaran
            $error = "NIK sudah terdaftar!";
        } else {
            // Insert data warga baru ke tabel warga
            $stmt = $pdo->prepare("INSERT INTO warga (nik, nama, alamat, no_hp) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nik, $nama, $alamat, $no_hp]);

            // Set flash message dan redirect ke halaman list warga
            $_SESSION['flash'] = "Data warga berhasil ditambahkan.";
            header("Location: list.php");
            exit;
        }
    }
}

// ─── SETUP HALAMAN ────────────────────────────────────────────────────────────
$pageTitle    = "Tambah Warga";
$pageSubtitle = "Input data warga baru";
$extraHead    = <<<HTML
<style>
.form-hero {
  background: linear-gradient(135deg, #0284c7 0%, #0369a1 55%, #1e3a5f 100%);
  border-radius: var(--radius-xl) var(--radius-xl) 0 0;
  padding: 32px 32px 40px;
  position: relative; overflow: hidden;
}
.form-hero::before {
  content:''; position:absolute; top:-50px; right:-50px;
  width:220px; height:220px; border-radius:50%;
  background:rgba(255,255,255,0.06);
}
.form-hero::after {
  content:''; position:absolute; bottom:-20px; left:20px;
  width:100px; height:100px; border-radius:50%;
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

/* Step indicator untuk panduan pengisian */
.step-bar {
  display:flex; align-items:center; gap:0;
  margin-bottom:28px; padding-bottom:20px;
  border-bottom:2px solid #f3f4f6;
}
.step-item { display:flex; align-items:center; gap:0; flex:1; }
.step-dot {
  width:32px; height:32px; border-radius:50%;
  display:flex; align-items:center; justify-content:center;
  font-size:12px; font-weight:700; flex-shrink:0;
}
.step-dot.active { background:var(--primary); color:#fff; box-shadow:0 4px 12px rgba(22,163,74,0.35); }
.step-dot.done   { background:#dcfce7; color:var(--primary); }
.step-dot.idle   { background:#f3f4f6; color:#9ca3af; }
.step-label { font-size:11px; font-weight:600; margin-left:8px; }
.step-label.active { color:var(--primary); }
.step-label.idle   { color:#9ca3af; }
.step-connector { flex:1; height:2px; background:#e5e7eb; margin:0 8px; }
.step-connector.done { background:#86efac; }

.field-wrap { margin-bottom:22px; }
.field-label {
  display:flex; align-items:center; gap:8px;
  font-size:12px; font-weight:600; color:#374151;
  margin-bottom:8px; text-transform:uppercase; letter-spacing:0.6px;
}
.field-label-icon {
  width:22px; height:22px; background:#e0f2fe; border-radius:6px;
  display:flex; align-items:center; justify-content:center; color:#0284c7; font-size:11px;
}
.required-dot { width:6px; height:6px; background:var(--danger); border-radius:50%; margin-left:auto; }
.field-input {
  width:100%; padding:12px 16px;
  border:2px solid #e5e7eb; border-radius:var(--radius-md);
  font-size:14px; font-family:inherit; color:#111827;
  background:#fafafa; transition:all 0.2s; outline:none; box-sizing:border-box;
}
.field-input:focus { border-color:#0284c7; background:#fff; box-shadow:0 0 0 4px rgba(2,132,199,0.08); }
.field-input::placeholder { color:#9ca3af; }
.field-hint { font-size:11.5px; color:#9ca3af; margin-top:6px; display:flex; align-items:center; gap:4px; }

.field-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:16px; }

/* Input NIK dengan font monospace agar mudah dibaca */
.nik-input { font-family:'JetBrains Mono',monospace; letter-spacing:1px; font-size:15px; }

/* Counter karakter untuk NIK */
.char-counter {
  display:flex; justify-content:space-between;
  font-size:11px; color:#9ca3af; margin-top:4px;
}

.form-actions {
  display:flex; gap:12px; margin-top:28px;
  padding-top:24px; border-top:2px solid #f3f4f6;
}
.btn-submit {
  flex:1; padding:13px 24px;
  background:linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
  color:#fff; border:none; border-radius:var(--radius-md);
  font-size:14px; font-weight:700; cursor:pointer;
  transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:8px;
}
.btn-submit:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(2,132,199,0.35); }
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
<div class="form-container" style="max-width:620px; margin: 0 auto;">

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
    <div class="form-hero-badge"><i class="bi bi-people-fill"></i> DATA KEPENDUDUKAN</div>
    <div class="form-hero-icon"><i class="bi bi-person-vcard-fill"></i></div>
    <h2 class="form-hero-title">Tambah Data Warga</h2>
    <p class="form-hero-sub">Daftarkan warga baru ke sistem inventaris desa</p>
  </div>

  <div class="form-premium">
    <!-- Step indicator visual sebagai panduan pengisian form -->
    <div class="step-bar">
      <div class="step-item">
        <div class="step-dot active">1</div>
        <span class="step-label active">Identitas</span>
      </div>
      <div class="step-connector"></div>
      <div class="step-item">
        <div class="step-dot idle">2</div>
        <span class="step-label idle">Kontak</span>
      </div>
      <div class="step-connector"></div>
      <div class="step-item">
        <div class="step-dot idle">3</div>
        <span class="step-label idle">Selesai</span>
      </div>
    </div>

    <form method="POST" id="formWarga">

      <!-- Input NIK (harus 16 digit angka) -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-card-text"></i></span>
          Nomor Induk Kependudukan (NIK)
          <span class="required-dot"></span>
        </div>
        <input type="text" name="nik" id="nikInput" class="field-input nik-input"
               placeholder="1234567890123456" maxlength="16"
               value="<?= htmlspecialchars($_POST['nik'] ?? '') ?>" required autofocus>
        <div class="char-counter">
          <span class="field-hint" style="margin:0;"><i class="bi bi-info-circle"></i> 16 digit sesuai KTP</span>
          <!-- Counter dinamis menunjukkan jumlah karakter NIK -->
          <span id="nikCount">0 / 16</span>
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
               placeholder="Masukkan nama lengkap sesuai KTP"
               value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required>
      </div>

      <!-- Input Alamat (opsional) -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-geo-alt-fill"></i></span>
          Alamat Lengkap
        </div>
        <textarea name="alamat" class="field-input" rows="3"
                  placeholder="Jl. ... Rt/Rw ... Desa/Kel ... Kec ..."
                  style="resize:vertical; line-height:1.6;"><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
      </div>

      <!-- Input Nomor HP (opsional, untuk notifikasi) -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-phone-fill"></i></span>
          Nomor HP / WhatsApp
        </div>
        <input type="text" name="no_hp" class="field-input"
               placeholder="Contoh: 081234567890"
               value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>">
        <div class="field-hint"><i class="bi bi-whatsapp"></i> Digunakan untuk notifikasi peminjaman</div>
      </div>

      <!-- Tombol aksi -->
      <div class="form-actions">
        <a href="list.php" class="btn-cancel"><i class="bi bi-arrow-left"></i> Batal</a>
        <button type="submit" name="simpan" class="btn-submit">
          <i class="bi bi-person-check-fill"></i> Daftarkan Warga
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
  // Hapus semua karakter non-angka (NIK hanya berisi digit)
  nikInput.value = nikInput.value.replace(/\D/g,'');

  // Update counter dan ubah warna hijau jika sudah 16 digit
  nikCount.textContent = nikInput.value.length + ' / 16';
  nikCount.style.color = nikInput.value.length === 16 ? '#16a34a' : '#9ca3af';
});

// Inisialisasi counter saat halaman dimuat pertama kali
nikCount.textContent = nikInput.value.length + ' / 16';
</script>

<?php include "../../config/layout_bottom.php"; ?>
