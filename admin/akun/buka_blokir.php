<?php
require_once "../../config/auth_check.php";
requireRole("ADMIN");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    $_SESSION['flash'] = "ID user tidak valid.";
    header("Location: list.php");
    exit;
}

// Buka blokir: set status AKTIF dan kosongkan tanggal blokir
$stmt = $pdo->prepare("UPDATE users SET status=?, blokir_sampai=NULL WHERE id_user=?");
$ok = $stmt->execute([STATUS_AKTIF, $id]);

$_SESSION['flash'] = $ok ? "Blokir akun berhasil dibuka." : "Gagal membuka blokir akun.";
header("Location: list.php");
exit;
?>
