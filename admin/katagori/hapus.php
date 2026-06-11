<?php
require_once "../../config/auth_check.php";
requireRole("ADMIN");

$id = intval($_GET["id"] ?? 0);
if ($id <= 0) { header("Location: list.php"); exit; }

// Check if kategori exists
$katagori = $pdo->prepare("SELECT * FROM katagori WHERE id_katagori = ?");
$katagori->execute([$id]);
$data = $katagori->fetch(PDO::FETCH_ASSOC);
if (!$data) {
    $_SESSION["flash"] = "Kategori tidak ditemukan.";
    header("Location: list.php");
    exit;
}

// Check if kategori is being used by alat
$cekAlat = $pdo->prepare("SELECT COUNT(*) FROM alat WHERE id_katagori = ?");
$cekAlat->execute([$id]);
$jumlahAlat = $cekAlat->fetchColumn();

if ($jumlahAlat > 0) {
    $_SESSION["flash_error"] = "Gagal hapus! Kategori <strong>" . htmlspecialchars($data['nm_katagori']) . "</strong> masih digunakan oleh <strong>$jumlahAlat unit alat</strong>. Hapus atau pindahkan alat terlebih dahulu.";
    header("Location: list.php");
    exit;
}

// Safe to delete
$hapus = $pdo->prepare("DELETE FROM katagori WHERE id_katagori = ?");
$hapus->execute([$id]);

$_SESSION["flash"] = "Kategori <strong>" . htmlspecialchars($data['nm_katagori']) . "</strong> berhasil dihapus.";
header("Location: list.php");
exit;
