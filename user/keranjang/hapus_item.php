<?php
// user/keranjang/hapus_item.php
require_once "../../config/auth_check.php";
requireRole("USER");

$id_user = $_SESSION["id_user"];
$id_item = (int)($_GET['id_item'] ?? 0);

if ($id_item > 0) {
    // Pastikan item milik user ini
    $stmt = $pdo->prepare("
        DELETE ki FROM keranjang_item ki
        JOIN keranjang k ON ki.id_keranjang = k.id_keranjang
        WHERE ki.id_item = ? AND k.id_user = ?
    ");
    $stmt->execute([$id_item, $id_user]);
}

// Jika keranjang kosong, hapus keranjangnya
$stmtK = $pdo->prepare("
    DELETE k FROM keranjang k
    WHERE k.id_user = ?
    AND NOT EXISTS (SELECT 1 FROM keranjang_item ki WHERE ki.id_keranjang = k.id_keranjang)
");
$stmtK->execute([$id_user]);

$_SESSION['flash_success'] = "Alat dihapus dari keranjang.";
header("Location: index.php");
exit;
