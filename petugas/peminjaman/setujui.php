<?php
// petugas/peminjaman/setujui.php
// Proses persetujuan peminjaman yang sudah diterima dari booking
// Mengubah status peminjaman menjadi DISETUJUI
require_once "../../config/auth_check.php";
requireRole("PETUGAS");

$id_peminjaman = (int)($_GET["id"] ?? 0);
if (!$id_peminjaman) {
    die("ID peminjaman tidak valid!");
}

try {
    $stmt = $pdo->prepare("CALL sp_peminjaman_setujui(?, ?)");
    $stmt->execute([$id_peminjaman, $_SESSION["id_user"]]);

    header("Location: list.php?success=disetujui");
    exit;
} catch (PDOException $e) {
    die("Gagal menyetujui peminjaman: " . $e->getMessage());
}
