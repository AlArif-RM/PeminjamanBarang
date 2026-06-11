<?php
require_once "../../config/auth_check.php";

requireRole("ADMIN");

$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: list.php");
    exit;
}

// cek apakah warga punya akun
$cekAkun = $pdo->prepare("SELECT * FROM users WHERE id_warga = ?");
$cekAkun->execute([$id]);

if ($cekAkun->rowCount() > 0) {
    $_SESSION['flash'] = "Warga tidak bisa dihapus karena sudah memiliki akun!";
    header("Location: list.php");
    exit;
}

$stmt = $pdo->prepare("DELETE FROM warga WHERE id_warga = ?");
$stmt->execute([$id]);

$_SESSION['flash'] = "Data warga berhasil dihapus.";
header("Location: list.php");
exit;
