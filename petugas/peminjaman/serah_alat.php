<?php
// petugas/peminjaman/serah_alat.php
// Proses serah terima alat dari petugas ke peminjam
// Mengubah status alat menjadi dipinjam dan mencatat tanggal pinjam
require_once "../../config/auth_check.php";
requireRole("PETUGAS");

$id_peminjaman = (int)($_GET["id"] ?? 0);
if (!$id_peminjaman) {
    die("ID peminjaman tidak valid!");
}

try {
    $stmt = $pdo->prepare("CALL sp_peminjaman_serah_alat(?, ?)");
    $stmt->execute([$id_peminjaman, $_SESSION["id_user"]]);

    header("Location: list.php?success=diserahkan");
    exit;
} catch (PDOException $e) {
    die("Gagal menyerahkan alat: " . $e->getMessage());
}
