<?php
// auth/register.php
// Halaman pendaftaran akun baru untuk warga desa
// Validasi keamanan password: harus mengandung huruf besar, huruf kecil, angka, dan simbol

require_once "../config/config.php";
require_once "../config/helper.php";
secureSessionStart();
securityHeaders();
require_once "../config/koneksi.php";

$error = "";
$success = "";

// Jika sudah login, redirect ke halaman utama
if (isset($_SESSION["id_user"])) {
    header("Location: ../index.php");
    exit;
}

// ─── FUNGSI VALIDASI KEKUATAN PASSWORD ───────────────────────────────────────
/**
 * Memeriksa apakah password memenuhi syarat keamanan:
 * - Minimal 8 karakter
 * - Mengandung huruf besar (A-Z)
 * - Mengandung huruf kecil (a-z)
 * - Mengandung angka (0-9)
 * - Mengandung simbol/karakter khusus (!@#$% dll)
 */
function validatePassword(string $password): array {
    $errors = [];

    // Cek panjang minimal
    if (strlen($password) < 8) {
        $errors[] = "Minimal 8 karakter";
    }
    // Cek huruf besar
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Minimal 1 huruf besar (A-Z)";
    }
    // Cek huruf kecil
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Minimal 1 huruf kecil (a-z)";
    }
    // Cek angka
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Minimal 1 angka (0-9)";
    }
    // Cek simbol/karakter khusus
    if (!preg_match('/[\W_]/', $password)) {
        $errors[] = "Minimal 1 simbol (!, @, #, \$, %, dll)";
    }

    return $errors;
}

// ─── PROSES FORM REGISTRASI ───────────────────────────────────────────────────
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    requireCsrfToken();
    // Ambil dan bersihkan input dari form
    $nik      = trim($_POST["nik"] ?? "");
    $nama     = trim($_POST["nama"] ?? "");
    $alamat   = trim($_POST["alamat"] ?? "");
    $no_hp    = trim($_POST["no_hp"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $password2 = $_POST["password2"] ?? "";

    // Validasi: semua field wajib diisi
    if (!$nik || !$nama || !$alamat || !$no_hp || !$username || !$password || !$password2) {
        $error = "Semua data wajib diisi!";
    }
    // Validasi: konfirmasi password harus sama
    elseif ($password !== $password2) {
        $error = "Konfirmasi password tidak sama!";
    }
    else {
        // Validasi kekuatan password menggunakan fungsi validatePassword()
        $pwErrors = validatePassword($password);
        if (!empty($pwErrors)) {
            $error = "Password tidak memenuhi syarat keamanan: " . implode(", ", $pwErrors) . ".";
        } else {
            // Jika semua validasi lolos, proses registrasi dengan transaksi database
            try {
                $pdo->beginTransaction();

                // Cek apakah username sudah digunakan
                $s = $pdo->prepare("SELECT id_user FROM users WHERE username=?");
                $s->execute([$username]);
                if ($s->fetch()) {
                    $pdo->rollBack();
                    $error = "Username sudah digunakan!";
                } else {
                    // Cek apakah NIK sudah terdaftar di data warga
                    $s = $pdo->prepare("SELECT id_warga FROM warga WHERE nik=?");
                    $s->execute([$nik]);
                    $w = $s->fetch();

                    if ($w) {
                        // NIK sudah ada → pakai ID warga yang sudah ada
                        $id_warga = $w["id_warga"];
                    } else {
                        // NIK belum ada → buat data warga baru
                        $s = $pdo->prepare("INSERT INTO warga (nik,nama,alamat,no_hp) VALUES(?,?,?,?)");
                        $s->execute([$nik, $nama, $alamat, $no_hp]);
                        $id_warga = $pdo->lastInsertId();
                    }

                    // Cek apakah NIK ini sudah memiliki akun user
                    $s = $pdo->prepare("SELECT id_user FROM users WHERE id_warga=?");
                    $s->execute([$id_warga]);
                    if ($s->fetch()) {
                        $pdo->rollBack();
                        $error = "NIK ini sudah memiliki akun!";
                    } else {
                        // Hash password dengan algoritma BCRYPT yang aman
                        $hash = password_hash($password, PASSWORD_BCRYPT);

                        // Buat akun user baru dengan role USER dan status AKTIF
                        $pdo->prepare("INSERT INTO users (id_warga,username,password,role,status) VALUES(?,?,?,'USER','AKTIF')")
                            ->execute([$id_warga, $username, $hash]);

                        $pdo->commit();
                        $success = "Akun berhasil dibuat! Silakan login.";
                    }
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Terjadi kesalahan: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Akun – SiPinjam Desa</title>  <link rel="stylesheet" href="../assets/css/bootstrap-icons-offline.css">
  <link rel="stylesheet" href="../assets/css/theme.css">
  <style>
  /* ─── Password Strength Meter ──────────────────────────────────────────────── */
  .pw-strength-wrap {
    margin-top: 10px;
  }
  .pw-strength-bar-track {
    height: 5px;
    background: #e5e7eb;
    border-radius: 99px;
    overflow: hidden;
    margin-bottom: 8px;
  }
  .pw-strength-bar {
    height: 100%;
    border-radius: 99px;
    width: 0%;
    transition: width 0.35s cubic-bezier(.16,1,.3,1), background 0.3s;
  }
  .pw-strength-label {
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.3px;
  }

  /* ─── Checklist Persyaratan Password ─────────────────────────────────────── */
  .pw-requirements {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 14px;
    margin-top: 8px;
    display: none; /* Hanya tampil saat user mulai mengetik */
  }
  .pw-requirements.show { display: block; }
  .pw-req-title { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }
  .pw-req-list  { display: flex; flex-direction: column; gap: 5px; }
  .pw-req-item  { display: flex; align-items: center; gap: 8px; font-size: 12px; color: #94a3b8; transition: color 0.2s; }
  .pw-req-item.met { color: #16a34a; }
  .pw-req-dot   { width: 14px; height: 14px; border-radius: 50%; background: #e2e8f0; border: 2px solid #cbd5e1; display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: all 0.2s; font-size: 8px; color: transparent; }
  .pw-req-item.met .pw-req-dot { background: #16a34a; border-color: #16a34a; color: #fff; }

  /* ─── Password Input Wrapper (show/hide toggle) ───────────────────────────── */
  .pw-wrapper   { position: relative; }
  .pw-toggle    { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #9ca3af; cursor: pointer; font-size: 15px; padding: 0; transition: color 0.15s; }
  .pw-toggle:hover { color: var(--primary); }
  .pw-input     { padding-right: 44px !important; }

  /* ─── Match indicator ─────────────────────────────────────────────────────── */
  .match-indicator { font-size: 12px; margin-top: 5px; display: flex; align-items: center; gap: 5px; min-height: 18px; }
  .match-ok   { color: #16a34a; }
  .match-fail { color: #dc2626; }
  </style>
</head>
<body>
<div class="auth-page">

  <!-- Bagian kiri: branding & fitur -->
  <div class="auth-brand-side">
    <div class="auth-brand-logo">🏛️</div>
    <h1 class="auth-brand-title">Daftar Sekarang</h1>
    <p class="auth-brand-desc">Bergabung sebagai warga desa dan nikmati kemudahan pinjam alat inventaris desa kapan saja.</p>
    <div class="auth-features">
      <div class="auth-feature-item">
        <div class="auth-feature-icon"><i class="bi bi-person-plus"></i></div>
        Registrasi Mudah &amp; Cepat
      </div>
      <div class="auth-feature-item">
        <div class="auth-feature-icon"><i class="bi bi-box-seam"></i></div>
        Akses Katalog Alat Desa
      </div>
      <div class="auth-feature-item">
        <div class="auth-feature-icon"><i class="bi bi-shield-check"></i></div>
        Password Aman &amp; Terenkripsi
      </div>
    </div>
  </div>

  <!-- Bagian kanan: form registrasi -->
  <div class="auth-form-side">
    <div class="auth-form-box" style="max-width:480px;">
      <h2 class="auth-form-heading">Buat Akun Baru</h2>
      <p class="auth-form-subheading">Isi data sesuai identitas diri Anda</p>

      <!-- Tampilkan pesan error jika ada -->
      <?php if ($error): ?>
        <div class="alert alert-danger">
          <span class="alert-icon"><i class="bi bi-exclamation-circle-fill"></i></span>
          <span><?= htmlspecialchars($error) ?></span>
        </div>
      <?php endif; ?>

      <!-- Tampilkan pesan sukses jika registrasi berhasil -->
      <?php if ($success): ?>
        <div class="alert alert-success">
          <span class="alert-icon"><i class="bi bi-check-circle-fill"></i></span>
          <span>
            <?= htmlspecialchars($success) ?>
            <a href="login.php" style="color:var(--success);font-weight:700;">Klik disini untuk login</a>
          </span>
        </div>
      <?php endif; ?>

      <form method="POST" autocomplete="off" id="regForm">
        <?= csrfField() ?>

        <!-- Grid 2 kolom: NIK dan No HP -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">NIK <span class="required">*</span></label>
            <!-- Input NIK: hanya angka, 16 digit -->
            <input type="text" name="nik" id="nikInput" class="form-control"
                   maxlength="16" placeholder="16 digit NIK"
                   value="<?= htmlspecialchars($_POST['nik'] ?? '') ?>" required>
            <div id="nikCountWrap" style="font-size:11px;color:#9ca3af;margin-top:4px;text-align:right;">
              <span id="nikCount">0</span>/16
            </div>
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">No HP <span class="required">*</span></label>
            <input type="text" name="no_hp" class="form-control"
                   placeholder="08xx"
                   value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>" required>
          </div>
        </div>

        <!-- Nama Lengkap -->
        <div class="form-group" style="margin-top:14px;">
          <label class="form-label">Nama Lengkap <span class="required">*</span></label>
          <input type="text" name="nama" class="form-control"
                 placeholder="Nama sesuai KTP"
                 value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required>
        </div>

        <!-- Alamat -->
        <div class="form-group">
          <label class="form-label">Alamat <span class="required">*</span></label>
          <textarea name="alamat" class="form-control" rows="2"
                    placeholder="Alamat lengkap" required><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
        </div>

        <div class="divider"></div>

        <!-- Username -->
        <div class="form-group">
          <label class="form-label">Username <span class="required">*</span></label>
          <input type="text" name="username" class="form-control"
                 placeholder="Buat username unik"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
        </div>

        <!-- Password dengan strength meter -->
        <div class="form-group">
          <label class="form-label">Password <span class="required">*</span></label>
          <div class="pw-wrapper">
            <!-- Input password: minimal 8 karakter, harus ada huruf besar/kecil, angka, simbol -->
            <input type="password" name="password" id="pwInput" class="form-control pw-input"
                   placeholder="Min. 8 karakter, huruf besar, angka &amp; simbol" required>
            <button type="button" class="pw-toggle" onclick="togglePw('pwInput','pwIcon1')">
              <i class="bi bi-eye-slash" id="pwIcon1"></i>
            </button>
          </div>

          <!-- Strength meter bar: menampilkan level kekuatan password secara visual -->
          <div class="pw-strength-wrap" id="strengthWrap" style="display:none;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px;">
              <div class="pw-req-title" style="margin:0;">Kekuatan password</div>
              <span class="pw-strength-label" id="strengthLabel">—</span>
            </div>
            <div class="pw-strength-bar-track">
              <div class="pw-strength-bar" id="strengthBar"></div>
            </div>
          </div>

          <!-- Checklist persyaratan password (tampil saat mengetik) -->
          <div class="pw-requirements" id="pwRequirements">
            <div class="pw-req-title">Syarat Password Kuat</div>
            <div class="pw-req-list">
              <div class="pw-req-item" id="req-length">
                <div class="pw-req-dot">✓</div>
                <span>Minimal 8 karakter</span>
              </div>
              <div class="pw-req-item" id="req-upper">
                <div class="pw-req-dot">✓</div>
                <span>Huruf besar (A-Z)</span>
              </div>
              <div class="pw-req-item" id="req-lower">
                <div class="pw-req-dot">✓</div>
                <span>Huruf kecil (a-z)</span>
              </div>
              <div class="pw-req-item" id="req-number">
                <div class="pw-req-dot">✓</div>
                <span>Angka (0-9)</span>
              </div>
              <div class="pw-req-item" id="req-symbol">
                <div class="pw-req-dot">✓</div>
                <span>Simbol (!, @, #, $, %, dll)</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Konfirmasi Password -->
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Konfirmasi Password <span class="required">*</span></label>
          <div class="pw-wrapper">
            <input type="password" name="password2" id="pw2Input" class="form-control pw-input"
                   placeholder="Ulangi password Anda" required>
            <button type="button" class="pw-toggle" onclick="togglePw('pw2Input','pwIcon2')">
              <i class="bi bi-eye-slash" id="pwIcon2"></i>
            </button>
          </div>
          <!-- Indikator apakah password dan konfirmasi cocok -->
          <div class="match-indicator" id="matchIndicator"></div>
        </div>

        <!-- Tombol submit -->
        <button type="submit" class="btn btn-primary w-100" style="margin-top:20px;padding:11px;"
                id="submitBtn">
          <i class="bi bi-person-check"></i> Daftar Sekarang
        </button>
      </form>

      <!-- Link ke halaman login -->
      <p style="text-align:center;margin-top:20px;font-size:13.5px;color:var(--gray-500);">
        Sudah punya akun?
        <a href="login.php" style="color:var(--primary);font-weight:600;text-decoration:none;">Masuk di sini</a>
      </p>
    </div>
  </div>
</div>

<script>
// ─── Counter NIK (hanya terima angka) ────────────────────────────────────────
const nikInput = document.getElementById('nikInput');
const nikCount = document.getElementById('nikCount');
if (nikInput) {
  // Inisialisasi counter dengan panjang nilai awal (jika ada dari POST)
  nikCount.textContent = nikInput.value.length;
  nikInput.addEventListener('input', () => {
    nikInput.value = nikInput.value.replace(/\D/g, ''); // Hapus karakter non-angka
    nikCount.textContent = nikInput.value.length;
    nikCount.style.color = nikInput.value.length === 16 ? '#16a34a' : '#9ca3af';
  });
}

// ─── Toggle show/hide password ────────────────────────────────────────────────
function togglePw(inputId, iconId) {
  const f = document.getElementById(inputId);
  const i = document.getElementById(iconId);
  if (f.type === 'password') {
    f.type = 'text';
    i.className = 'bi bi-eye'; // Ikon mata terbuka
  } else {
    f.type = 'password';
    i.className = 'bi bi-eye-slash'; // Ikon mata tertutup
  }
}

// ─── Password Strength Checker ────────────────────────────────────────────────
const pwInput       = document.getElementById('pwInput');
const pw2Input      = document.getElementById('pw2Input');
const strengthBar   = document.getElementById('strengthBar');
const strengthLabel = document.getElementById('strengthLabel');
const strengthWrap  = document.getElementById('strengthWrap');
const pwReqs        = document.getElementById('pwRequirements');
const matchEl       = document.getElementById('matchIndicator');

/**
 * Cek apakah password memenuhi tiap syarat keamanan
 * @param {string} pw - nilai password dari input
 * @returns {object} - objek boolean untuk tiap syarat
 */
function checkRequirements(pw) {
  return {
    length: pw.length >= 8,              // minimal 8 karakter
    upper:  /[A-Z]/.test(pw),            // ada huruf besar
    lower:  /[a-z]/.test(pw),            // ada huruf kecil
    number: /[0-9]/.test(pw),            // ada angka
    symbol: /[\W_]/.test(pw),            // ada simbol/spesial karakter
  };
}

/**
 * Hitung skor kekuatan password (0-5) berdasarkan syarat terpenuhi
 * Kembalikan label dan warna sesuai skor
 */
function getStrength(reqs) {
  const score = Object.values(reqs).filter(Boolean).length;
  // Map skor ke label dan warna yang bermakna
  if (score <= 1) return { label: 'Sangat Lemah', color: '#ef4444', pct: 20 };
  if (score === 2) return { label: 'Lemah',        color: '#f97316', pct: 40 };
  if (score === 3) return { label: 'Cukup',        color: '#eab308', pct: 60 };
  if (score === 4) return { label: 'Kuat',         color: '#22c55e', pct: 80 };
  return                  { label: 'Sangat Kuat',  color: '#16a34a', pct: 100 };
}

// Event listener: jalankan checker setiap kali user mengetik di field password
pwInput.addEventListener('input', () => {
  const val  = pwInput.value;
  const reqs = checkRequirements(val);

  if (val.length === 0) {
    // Sembunyikan semua elemen jika field kosong
    strengthWrap.style.display = 'none';
    pwReqs.classList.remove('show');
    return;
  }

  // Tampilkan strength bar dan checklist
  strengthWrap.style.display = 'block';
  pwReqs.classList.add('show');

  // Update strength bar
  const s = getStrength(reqs);
  strengthBar.style.width      = s.pct + '%';
  strengthBar.style.background = s.color;
  strengthLabel.textContent    = s.label;
  strengthLabel.style.color    = s.color;

  // Update setiap item checklist: tambah class 'met' jika syarat terpenuhi
  document.getElementById('req-length').classList.toggle('met', reqs.length);
  document.getElementById('req-upper').classList.toggle('met',  reqs.upper);
  document.getElementById('req-lower').classList.toggle('met',  reqs.lower);
  document.getElementById('req-number').classList.toggle('met', reqs.number);
  document.getElementById('req-symbol').classList.toggle('met', reqs.symbol);

  // Periksa ulang match setiap kali password berubah
  checkMatch();
});

// ─── Match Indicator (password vs konfirmasi) ─────────────────────────────────
function checkMatch() {
  const pw  = pwInput.value;
  const pw2 = pw2Input.value;

  if (pw2.length === 0) {
    matchEl.innerHTML = ''; // Kosongkan jika belum diisi
    return;
  }

  if (pw === pw2) {
    // Password cocok: tampilkan tanda centang hijau
    matchEl.innerHTML = '<i class="bi bi-check-circle-fill match-ok"></i><span class="match-ok">Password cocok</span>';
  } else {
    // Password tidak cocok: tampilkan tanda silang merah
    matchEl.innerHTML = '<i class="bi bi-x-circle-fill match-fail"></i><span class="match-fail">Password tidak cocok</span>';
  }
}

// Jalankan cek match setiap kali konfirmasi password berubah
pw2Input.addEventListener('input', checkMatch);

// ─── Validasi sisi klien sebelum submit ───────────────────────────────────────
document.getElementById('regForm').addEventListener('submit', function(e) {
  const pw   = pwInput.value;
  const reqs = checkRequirements(pw);
  const allMet = Object.values(reqs).every(Boolean);

  // Jika ada syarat yang belum terpenuhi, cegah submit
  if (!allMet) {
    e.preventDefault();
    pwReqs.classList.add('show');
    pwInput.focus();
    // Highlight checklist agar user tahu
    pwReqs.style.background = '#fff1f2';
    setTimeout(() => { pwReqs.style.background = '#f8fafc'; }, 600);
    return;
  }

  // Jika password tidak cocok dengan konfirmasi, cegah submit
  if (pw !== pw2Input.value) {
    e.preventDefault();
    pw2Input.focus();
  }
});
</script>
</body>
</html>
