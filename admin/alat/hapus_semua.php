<?php
require_once "../../config/auth_check.php";

requireRole("ADMIN");

$id_katagori  = intval($_GET["id_katagori"]);
$nama_alat  = $_GET["nama_alat"] ?? "";
$harga_alat = floatval($_GET["harga_alat"]);

$stmt = $pdo->prepare("
    DELETE FROM alat
    WHERE id_katagori=? AND nama_alat=? AND harga_alat=?
");
$stmt->execute([$id_katagori, $nama_alat, $harga_alat]);

$_SESSION["flash"] = "Semua alat dalam grup berhasil dihapus!";
header("Location: list.php");
exit;
