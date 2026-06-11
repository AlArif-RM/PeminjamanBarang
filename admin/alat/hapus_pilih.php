<?php
require_once "../../config/auth_check.php";

requireRole("ADMIN");

if (!isset($_SESSION["selected_alat"]) || count($_SESSION["selected_alat"]) == 0) {
    die("Tidak ada alat yang dipilih!");
}

$id_alat = $_SESSION["selected_alat"];
unset($_SESSION["selected_alat"]);

$placeholders = implode(",", array_fill(0, count($id_alat), "?"));

$stmt = $pdo->prepare("DELETE FROM alat WHERE id_alat IN ($placeholders)");
$stmt->execute($id_alat);

$_SESSION["flash"] = "Alat yang dipilih berhasil dihapus!";
header("Location: list.php");
exit;
