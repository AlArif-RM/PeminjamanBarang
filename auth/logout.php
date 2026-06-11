<?php
require_once "../config/helper.php";
secureSessionStart();
require_once "../config/koneksi.php";

// ✅ Catat LOG LOGOUT sebelum session dihancurkan
if (isset($_SESSION["id_user"])) {
    $ip         = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR']  ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    try {
        $pdo->prepare("
            INSERT INTO log_login (id_user, username, aksi, role, ip_address, user_agent, keterangan)
            VALUES (?, ?, 'LOGOUT', ?, ?, ?, 'Logout manual')
        ")->execute([
            $_SESSION["id_user"],
            $_SESSION["username"],
            $_SESSION["role"],
            $ip,
            $user_agent
        ]);
    } catch (Exception $e) { /* Jangan hentikan proses */ }
}

// Hapus semua session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

// Redirect ke login
header("Location: login.php");
exit;
