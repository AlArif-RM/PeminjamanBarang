<?php
// user/keranjang/hapus_semua.php
require_once "../../config/auth_check.php";
requireRole("USER");

$id_user      = $_SESSION["id_user"];
$id_keranjang = (int)($_GET['id_keranjang'] ?? 0);

if ($id_keranjang > 0) {
    // Pastikan keranjang milik user
    $stmt = $pdo->prepare("DELETE FROM keranjang WHERE id_keranjang=? AND id_user=?");
    $stmt->execute([$id_keranjang, $id_user]);
}

$_SESSION['flash_success'] = "Keranjang dikosongkan.";
header("Location: index.php");
exit;
