<?php
session_start();

require_once "../config/koneksi.php";
require_once "../config/config.php";
require_once "../config/auto_unblock.php";

// Jika belum login
if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION["id_user"];

// Auto unblock jika masa blokir sudah lewat
autoUnblockUser($pdo, $id_user);

// Ambil data terbaru user dari database
$stmt = $pdo->prepare("SELECT role, status, blokir_sampai FROM users WHERE id_user = ?");
$stmt->execute([$id_user]);
$user = $stmt->fetch();

// Jika user tidak ditemukan
if (!$user) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

// Jika masih blokir
if ($user["status"] == STATUS_BLOKIR) {
    session_unset();
    session_destroy();
    header("Location: login.php?error=blokir");
    exit;
}

// Redirect sesuai role
if ($user["role"] == ROLE_USER) {
    header("Location: ../user/dashboard.php");
    exit;
} elseif ($user["role"] == ROLE_PETUGAS) {
    header("Location: ../petugas/dashboard.php");
    exit;
} elseif ($user["role"] == ROLE_ADMIN) {
    header("Location: ../admin/dashboard.php");
    exit;
} else {
    session_unset();
    session_destroy();
    die("Role tidak valid!");
}
