<?php
require_once "../../config/auth_check.php";
requireRole("ADMIN");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    $_SESSION['flash'] = "ID user tidak valid.";
    header("Location: list.php");
    exit;
}

// Optional safety: jangan blokir diri sendiri
if (!empty($_SESSION['id_user']) && (int)$_SESSION['id_user'] === $id) {
    $_SESSION['flash'] = "Tidak bisa memblokir akun yang sedang login.";
    header("Location: list.php");
    exit;
}

// Blokir 30 tahun dari hari ini
$blokirSampai = (new DateTime('now'))->modify('+30 years')->format('Y-m-d');
$stmt = $pdo->prepare("UPDATE users SET status=?, blokir_sampai=? WHERE id_user=?");
$ok = $stmt->execute([STATUS_BLOKIR, $blokirSampai, $id]);

$_SESSION['flash'] = $ok ? "Akun berhasil diblokir sampai {$blokirSampai}." : "Gagal memblokir akun.";
header("Location: list.php");
exit;
?>
