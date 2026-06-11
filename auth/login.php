<?php
require_once "../config/helper.php";
secureSessionStart();
securityHeaders();
require_once "../config/koneksi.php";
$error = "";

// Helper: catat log login
function catatLogLogin($pdo, $id_user, $username, $aksi, $role = null, $keterangan = null) {
    $ip         = $_SERVER['HTTP_X_FORWARDED_FOR']  ?? $_SERVER['REMOTE_ADDR']     ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    try {
        $pdo->prepare("
            INSERT INTO log_login (id_user, username, aksi, role, ip_address, user_agent, keterangan)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ")->execute([$id_user, $username, $aksi, $role, $ip, $user_agent, $keterangan]);
    } catch (Exception $e) { /* Jangan hentikan proses jika tabel belum ada */ }
}

if (isset($_SESSION["id_user"])) {
    if ($_SESSION["role"] == "USER")        { header("Location: ../user/dashboard.php"); exit; }
    elseif ($_SESSION["role"] == "PETUGAS") { header("Location: ../petugas/dashboard.php"); exit; }
    elseif ($_SESSION["role"] == "ADMIN")   { header("Location: ../admin/dashboard.php"); exit; }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    requireCsrfToken();
    $username = trim($_POST["username"] ?? "");
    $password = trim($_POST["password"] ?? "");

    if ($username == "" || $password == "") {
        $error = "Username dan password wajib diisi!";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = "Username atau password salah!";
            // Catat percobaan login gagal — username tidak ditemukan
            catatLogLogin($pdo, null, $username, 'LOGIN_GAGAL', null, 'Username tidak ditemukan');
        } elseif (!password_verify($password, $user["password"])) {
            $error = "Username atau password salah!";
            // Catat percobaan login gagal — password salah
            catatLogLogin($pdo, $user["id_user"], $username, 'LOGIN_GAGAL', $user["role"], 'Password salah');
        } else {
            // Auto-unblock jika semua denda sudah lunas
            if ($user["status"] == "BLOKIR") {
                $stmtD = $pdo->prepare("
                    SELECT COUNT(*) FROM denda d WHERE d.status='BELUM_LUNAS'
                    AND EXISTS (SELECT 1 FROM detail_peminjaman dp
                        JOIN peminjaman p ON dp.id_peminjaman=p.id_peminjaman
                        WHERE dp.id_detail=d.id_detail AND p.id_user=?)
                ");
                $stmtD->execute([$user["id_user"]]);
                $sisaDenda = $stmtD->fetchColumn();
                if ($sisaDenda == 0) {
                    $pdo->prepare("UPDATE users SET status='AKTIF', blokir_sampai=NULL WHERE id_user=?")->execute([$user["id_user"]]);
                    $stmt2 = $pdo->prepare("SELECT * FROM users WHERE id_user=?");
                    $stmt2->execute([$user["id_user"]]);
                    $user = $stmt2->fetch();
                }
            }

            session_regenerate_id(true);
            // Set session
            $_SESSION["id_user"]     = $user["id_user"];
            $_SESSION["username"]    = $user["username"];
            $_SESSION["role"]        = $user["role"];
            $_SESSION["id_warga"]    = $user["id_warga"];
            $_SESSION["status_akun"] = $user["status"];

            // ✅ Catat LOG LOGIN berhasil
            $ket = $user["status"] == "BLOKIR" ? "Login berhasil (akun terblokir)" : "Login berhasil";
            catatLogLogin($pdo, $user["id_user"], $user["username"], 'LOGIN', $user["role"], $ket);

            if ($user["role"] == "USER")        { header("Location: ../user/dashboard.php"); exit; }
            elseif ($user["role"] == "PETUGAS") { header("Location: ../petugas/dashboard.php"); exit; }
            elseif ($user["role"] == "ADMIN")   { header("Location: ../admin/dashboard.php"); exit; }
            else $error = "Role tidak dikenali!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login – SiPinjam Desa</title>
  <link rel="stylesheet" href="../assets/css/bootstrap-icons-offline.css">
  <link rel="stylesheet" href="../assets/css/theme.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-brand-side">
    <div class="auth-brand-logo">🏛️</div>
    <h1 class="auth-brand-title">SiPinjam Desa</h1>
    <p class="auth-brand-desc">Sistem Peminjaman Alat Inventaris Desa yang Modern, Transparan, dan Efisien.</p>
    <div class="auth-features">
      <div class="auth-feature-item"><div class="auth-feature-icon"><i class="bi bi-calendar-check"></i></div>Booking &amp; Peminjaman Online</div>
      <div class="auth-feature-item"><div class="auth-feature-icon"><i class="bi bi-shield-check"></i></div>Manajemen Inventaris Terpusat</div>
      <div class="auth-feature-item"><div class="auth-feature-icon"><i class="bi bi-bar-chart"></i></div>Laporan &amp; Statistik Real-Time</div>
      <div class="auth-feature-item"><div class="auth-feature-icon"><i class="bi bi-people"></i></div>Multi-Role: Admin, Petugas, Warga</div>
    </div>
  </div>
  <div class="auth-form-side">
    <div class="auth-form-box">
      <h2 class="auth-form-heading">Selamat Datang 👋</h2>
      <p class="auth-form-subheading">Masuk ke akun Anda untuk melanjutkan</p>

      <?php if ($error): ?>
        <div class="alert alert-danger">
          <span class="alert-icon"><i class="bi bi-exclamation-circle-fill"></i></span>
          <span><?= htmlspecialchars($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" autocomplete="off">
        <?= csrfField() ?>
        <div class="form-group">
          <label class="form-label">Username</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" id="pwdInput" class="form-control" placeholder="Masukkan password" required>
            <button type="button" onclick="togglePwd()" style="border:1.5px solid var(--gray-300);border-left:none;border-radius:0 var(--radius-sm) var(--radius-sm) 0;background:var(--white);padding:0 12px;cursor:pointer;color:var(--gray-500);">
              <i class="bi bi-eye" id="pwdIcon"></i>
            </button>
          </div>
        </div>
        <div style="background:var(--info-light);border:1px solid #bae6fd;border-radius:var(--radius-sm);padding:10px 14px;font-size:12.5px;color:#0369a1;margin-bottom:16px;">
          <i class="bi bi-info-circle"></i> Akun terblokir tetap bisa masuk, namun fitur booking &amp; pinjam tidak tersedia hingga blokir berakhir dan semua denda dilunasi.
        </div>
        <button type="submit" class="btn btn-primary w-100" style="padding:11px;">
          <i class="bi bi-box-arrow-in-right"></i> Masuk
        </button>
      </form>
      <p style="text-align:center;margin-top:24px;font-size:13.5px;color:var(--gray-500);">
        Belum punya akun? <a href="register.php" style="color:var(--primary);font-weight:600;text-decoration:none;">Daftar Warga Baru</a>
      </p>
    </div>
  </div>
</div>
<script>
function togglePwd(){const i=document.getElementById('pwdInput'),ic=document.getElementById('pwdIcon');if(i.type==='password'){i.type='text';ic.className='bi bi-eye-slash';}else{i.type='password';ic.className='bi bi-eye';}}
</script>
</body></html>
