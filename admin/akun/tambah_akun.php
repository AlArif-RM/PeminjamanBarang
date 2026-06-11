<?php
// admin/akun/tambah_akun.php
// Halaman untuk menambahkan akun baru (USER / PETUGAS / ADMIN)
// Hanya bisa diakses oleh role ADMIN

require_once "../../config/auth_check.php";
requireRole("ADMIN"); // Pastikan yang mengakses adalah ADMIN

$error = "";

// ─── PROSES FORM SIMPAN ───────────────────────────────────────────────────────
if (isset($_POST['simpan'])) {
    // Ambil dan bersihkan input dari form
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role     = $_POST['role'];

    // id_warga bersifat opsional; jika kosong set ke null
    $id_warga = ($_POST['id_warga'] != "") ? $_POST['id_warga'] : null;

    // Validasi: username, password, dan role wajib diisi
    if ($username == "" || $password == "" || $role == "") {
        $error = "Semua field wajib diisi.";
    } else {
        // Cek apakah username sudah digunakan di database
        $cek = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $cek->execute([$username]);

        if ($cek->rowCount() > 0) {
            // Username sudah terdaftar, tolak pendaftaran
            $error = "Username sudah digunakan!";
        } else {
            // Hash password menggunakan bcrypt sebelum disimpan ke database
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Insert akun baru ke tabel users dengan status default AKTIF
            $stmt = $pdo->prepare("INSERT INTO users (id_warga, username, password, role, status) VALUES (?, ?, ?, ?, 'AKTIF')");
            $stmt->execute([$id_warga, $username, $hash, $role]);

            // Set flash message dan redirect ke halaman list akun
            $_SESSION['flash'] = "Akun berhasil ditambahkan.";
            header("Location: list.php");
            exit;
        }
    }
}

// ─── AMBIL DATA WARGA YANG BELUM PUNYA AKUN ──────────────────────────────────
// Hanya tampilkan warga yang belum terhubung ke akun manapun (LEFT JOIN + IS NULL)
$stmtWarga = $pdo->query("
    SELECT w.id_warga, w.nama, w.nik
    FROM warga w
    LEFT JOIN users u ON w.id_warga = u.id_warga
    WHERE u.id_user IS NULL
    ORDER BY w.nama ASC
");
$warga = $stmtWarga->fetchAll(PDO::FETCH_ASSOC);

// ─── SETUP HALAMAN ────────────────────────────────────────────────────────────
$pageTitle    = "Tambah Akun";
$pageSubtitle = "Buat akun baru untuk warga/petugas/admin";
$extraHead    = <<<HTML
<style>
/* ===== FORM HERO DESIGN ===== */
.form-hero {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 60%, #064e20 100%);
  border-radius: var(--radius-xl) var(--radius-xl) 0 0;
  padding: 32px 32px 40px;
  position: relative;
  overflow: hidden;
}
.form-hero::before {
  content: '';
  position: absolute;
  top: -40px; right: -40px;
  width: 200px; height: 200px;
  border-radius: 50%;
  background: rgba(255,255,255,0.06);
}
.form-hero::after {
  content: '';
  position: absolute;
  bottom: -30px; left: 30px;
  width: 120px; height: 120px;
  border-radius: 50%;
  background: rgba(255,255,255,0.04);
}
.form-hero-icon {
  width: 64px; height: 64px;
  background: rgba(255,255,255,0.15);
  border-radius: var(--radius-lg);
  display: flex; align-items: center; justify-content: center;
  font-size: 28px;
  margin-bottom: 16px;
  backdrop-filter: blur(8px);
  border: 1px solid rgba(255,255,255,0.2);
  position: relative; z-index: 1;
}
.form-hero-title {
  font-size: 22px;
  font-weight: 700;
  color: #fff;
  margin: 0 0 4px;
  position: relative; z-index: 1;
}
.form-hero-sub {
  font-size: 13px;
  color: rgba(255,255,255,0.7);
  margin: 0;
  position: relative; z-index: 1;
}
.form-hero-badge {
  display: inline-flex; align-items: center; gap: 6px;
  background: rgba(255,255,255,0.12);
  border: 1px solid rgba(255,255,255,0.2);
  border-radius: var(--radius-full);
  padding: 4px 12px;
  font-size: 11px;
  font-weight: 600;
  color: rgba(255,255,255,0.85);
  margin-bottom: 14px;
  letter-spacing: 0.5px;
  position: relative; z-index: 1;
}

/* ===== FORM BODY ===== */
.form-premium {
  background: #fff;
  border-radius: 0 0 var(--radius-xl) var(--radius-xl);
  padding: 32px;
  box-shadow: var(--shadow-xl);
}

/* ===== FIELD DESIGN ===== */
.field-wrap {
  margin-bottom: 22px;
  position: relative;
}
.field-label {
  display: flex; align-items: center; gap: 8px;
  font-size: 12px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 8px;
  text-transform: uppercase;
  letter-spacing: 0.6px;
}
.field-label-icon {
  width: 22px; height: 22px;
  background: var(--primary-pale);
  border-radius: 6px;
  display: flex; align-items: center; justify-content: center;
  color: var(--primary);
  font-size: 11px;
}
.required-dot {
  width: 6px; height: 6px;
  background: var(--danger);
  border-radius: 50%;
  margin-left: auto;
}
.field-input {
  width: 100%;
  padding: 12px 16px;
  border: 2px solid #e5e7eb;
  border-radius: var(--radius-md);
  font-size: 14px;
  font-family: inherit;
  color: #111827;
  background: #fafafa;
  transition: all 0.2s ease;
  outline: none;
  box-sizing: border-box;
}
.field-input:focus {
  border-color: var(--primary);
  background: #fff;
  box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.08);
}
.field-input::placeholder { color: #9ca3af; }
.field-input[readonly] {
  background: #f3f4f6;
  color: #6b7280;
  cursor: not-allowed;
}
.field-hint {
  font-size: 11.5px;
  color: #9ca3af;
  margin-top: 6px;
  display: flex; align-items: center; gap: 4px;
}

/* ===== ROLE CARDS ===== */
.role-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
}
.role-card input[type=radio] { display: none; }
.role-card-label {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 16px 12px;
  border: 2px solid #e5e7eb;
  border-radius: var(--radius-md);
  cursor: pointer;
  transition: all 0.2s;
  background: #fafafa;
  text-align: center;
}
.role-card-label:hover { border-color: var(--primary-light); background: var(--primary-pale); }
.role-card input:checked + .role-card-label {
  border-color: var(--primary);
  background: var(--primary-pale);
  box-shadow: 0 0 0 3px rgba(22,163,74,0.12);
}
.role-card-icon {
  width: 40px; height: 40px;
  border-radius: var(--radius-md);
  display: flex; align-items: center; justify-content: center;
  font-size: 18px;
}
.role-card-icon.user    { background: #dbeafe; color: #2563eb; }
.role-card-icon.petugas { background: #fef3c7; color: #d97706; }
.role-card-icon.admin   { background: #fce7f3; color: #db2777; }
.role-card-name { font-size: 12px; font-weight: 700; color: #374151; }
.role-card-desc { font-size: 10.5px; color: #9ca3af; }

/* ===== DIVIDER ===== */
.form-divider {
  display: flex; align-items: center; gap: 12px;
  margin: 24px 0;
}
.form-divider-line { flex: 1; height: 1px; background: #e5e7eb; }
.form-divider-text { font-size: 11px; font-weight: 600; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.5px; }

/* ===== SUBMIT AREA ===== */
.form-actions {
  display: flex; gap: 12px;
  margin-top: 28px;
  padding-top: 24px;
  border-top: 2px solid #f3f4f6;
}
.btn-submit {
  flex: 1;
  padding: 13px 24px;
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: #fff;
  border: none;
  border-radius: var(--radius-md);
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s;
  display: flex; align-items: center; justify-content: center; gap: 8px;
  letter-spacing: 0.3px;
}
.btn-submit:hover {
  transform: translateY(-1px);
  box-shadow: 0 8px 20px rgba(22,163,74,0.35);
}
.btn-cancel {
  padding: 13px 20px;
  background: #f3f4f6;
  color: #6b7280;
  border: none;
  border-radius: var(--radius-md);
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  text-decoration: none;
  transition: all 0.2s;
  display: flex; align-items: center; gap: 7px;
  white-space: nowrap;
}
.btn-cancel:hover { background: #e5e7eb; color: #374151; }

/* ===== ERROR ===== */
.alert-premium {
  display: flex; align-items: flex-start; gap: 12px;
  padding: 14px 18px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-left: 4px solid var(--danger);
  border-radius: var(--radius-md);
  margin-bottom: 20px;
  font-size: 13.5px;
  color: #991b1b;
}
.alert-premium-icon { font-size: 16px; margin-top: 1px; flex-shrink: 0; }

/* ===== ANIMATE IN ===== */
/* form-container di-center dengan margin auto agar posisi di tengah konten (di luar sidebar) */
.form-container {
  animation: slideUp 0.4s cubic-bezier(.16,1,.3,1) both;
}
@keyframes slideUp {
  from { opacity: 0; transform: translateY(24px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* Password toggle */
.password-wrapper { position: relative; }
.password-toggle {
  position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
  cursor: pointer; color: #9ca3af; font-size: 15px;
  background: none; border: none; padding: 0;
  transition: color 0.15s;
}
.password-toggle:hover { color: var(--primary); }
</style>
HTML;
include "../../config/layout_admin_top.php";
?>

<!-- Form container di-center menggunakan margin: 0 auto agar tepat di tengah area konten (bukan layar penuh) -->
<div class="form-container" style="max-width:600px; margin: 0 auto;">

<?php if ($error != ""): ?>
  <!-- Tampilkan pesan error jika ada -->
  <div class="alert-premium">
    <span class="alert-premium-icon"><i class="bi bi-exclamation-triangle-fill"></i></span>
    <span><?= htmlspecialchars($error) ?></span>
  </div>
<?php endif; ?>

<div>
  <!-- Hero Header -->
  <div class="form-hero">
    <div class="form-hero-badge"><i class="bi bi-shield-lock-fill"></i> ADMIN PANEL</div>
    <div class="form-hero-icon"><i class="bi bi-person-plus-fill"></i></div>
    <h2 class="form-hero-title">Tambah Akun Baru</h2>
    <p class="form-hero-sub">Buat akun untuk warga, petugas, atau administrator sistem</p>
  </div>

  <!-- Form Body -->
  <div class="form-premium">
    <form method="POST">

      <!-- Field Username -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-at"></i></span>
          Username
          <span class="required-dot" title="Wajib diisi"></span>
        </div>
        <input type="text" name="username" class="field-input"
               placeholder="Masukkan username unik..."
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
               required autofocus autocomplete="off">
        <div class="field-hint"><i class="bi bi-info-circle"></i> Gunakan huruf kecil, angka, dan underscore</div>
      </div>

      <!-- Field Password dengan toggle show/hide -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-key-fill"></i></span>
          Password
          <span class="required-dot" title="Wajib diisi"></span>
        </div>
        <div class="password-wrapper">
          <input type="password" name="password" id="pwField" class="field-input"
                 placeholder="Masukkan password..." required style="padding-right:44px;">
          <button type="button" class="password-toggle" onclick="togglePw()" id="pwToggle">
            <i class="bi bi-eye-slash" id="pwIcon"></i>
          </button>
        </div>
        <div class="field-hint"><i class="bi bi-lock"></i> Password disimpan terenkripsi</div>
      </div>

      <!-- Pilihan Role dengan card visual -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-person-badge-fill"></i></span>
          Role Akun
          <span class="required-dot" title="Wajib diisi"></span>
        </div>
        <div class="role-grid">
          <label class="role-card">
            <input type="radio" name="role" value="USER" <?= ($_POST['role'] ?? '') == 'USER' ? 'checked' : '' ?>>
            <span class="role-card-label">
              <span class="role-card-icon user"><i class="bi bi-person-fill"></i></span>
              <span class="role-card-name">USER</span>
              <span class="role-card-desc">Warga desa</span>
            </span>
          </label>
          <label class="role-card">
            <input type="radio" name="role" value="PETUGAS" <?= ($_POST['role'] ?? '') == 'PETUGAS' ? 'checked' : '' ?>>
            <span class="role-card-label">
              <span class="role-card-icon petugas"><i class="bi bi-person-workspace"></i></span>
              <span class="role-card-name">PETUGAS</span>
              <span class="role-card-desc">Operator</span>
            </span>
          </label>
          <label class="role-card">
            <input type="radio" name="role" value="ADMIN" <?= ($_POST['role'] ?? '') == 'ADMIN' ? 'checked' : '' ?>>
            <span class="role-card-label">
              <span class="role-card-icon admin"><i class="bi bi-shield-fill"></i></span>
              <span class="role-card-name">ADMIN</span>
              <span class="role-card-desc">Administrator</span>
            </span>
          </label>
        </div>
        <!-- Hidden input karena radio card custom tidak submit langsung -->
        <input type="hidden" name="role" id="hiddenRole" value="">
      </div>

      <div class="form-divider">
        <div class="form-divider-line"></div>
        <span class="form-divider-text">Opsional</span>
        <div class="form-divider-line"></div>
      </div>

      <!-- Dropdown hubungkan ke data warga (opsional) -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-people-fill"></i></span>
          Hubungkan ke Data Warga
        </div>
        <select name="id_warga" class="field-input">
          <option value="">— Tidak dihubungkan —</option>
          <?php foreach ($warga as $w): ?>
            <!-- Hanya tampilkan warga yang belum punya akun -->
            <option value="<?= $w['id_warga'] ?>" <?= ($_POST['id_warga'] ?? '') == $w['id_warga'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($w['nama']) ?> · NIK <?= htmlspecialchars($w['nik']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="field-hint"><i class="bi bi-info-circle"></i> Pilih jika role USER dan warga sudah terdaftar di sistem</div>
      </div>

      <!-- Tombol aksi: Batal atau Simpan -->
      <div class="form-actions">
        <a href="list.php" class="btn-cancel"><i class="bi bi-arrow-left"></i> Batal</a>
        <button type="submit" name="simpan" class="btn-submit">
          <i class="bi bi-person-check-fill"></i> Buat Akun
        </button>
      </div>
    </form>
  </div>
</div>
</div>

<script>
// ─── Sinkronisasi role card dengan hidden input ───────────────────────────────
// Karena radio button disembunyikan secara visual, perlu hidden input untuk submit
document.querySelectorAll('.role-card input[type=radio]').forEach(r => {
  r.addEventListener('change', () => {
    // Saat radio berubah, update hidden input agar nilai role ikut terkirim
    document.getElementById('hiddenRole').value = r.value;
  });
});

// Pre-fill hidden role jika halaman di-reload dengan nilai yang sudah dipilih
const checked = document.querySelector('.role-card input[type=radio]:checked');
if (checked) document.getElementById('hiddenRole').value = checked.value;

// ─── Toggle visibilitas password ─────────────────────────────────────────────
function togglePw() {
  const f = document.getElementById('pwField');
  const i = document.getElementById('pwIcon');
  if (f.type === 'password') {
    f.type = 'text';                     // tampilkan password
    i.className = 'bi bi-eye';
  } else {
    f.type = 'password';                 // sembunyikan kembali
    i.className = 'bi bi-eye-slash';
  }
}
</script>

<?php include "../../config/layout_bottom.php"; ?>
