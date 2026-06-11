<?php
require_once "../../config/auth_check.php";
requireRole("ADMIN");



$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: list.php");
    exit;
}

// cegah hapus akun admin utama id=1
if ($id == 1) {
    $_SESSION['flash'] = "Akun admin utama tidak boleh dihapus!";
    header("Location: list.php");
    exit;
}

$stmt = $pdo->prepare("DELETE FROM users WHERE id_user = ?");
$stmt->execute([$id]);

$_SESSION['flash'] = "Akun berhasil dihapus.";
header("Location: list.php");
exit;
