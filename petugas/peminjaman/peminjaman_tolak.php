<?php
// petugas/peminjaman/peminjaman_tolak.php
// Proses penolakan peminjaman oleh petugas
// Mengubah status peminjaman menjadi DITOLAK dan membebaskan alat kembali
require_once "../../config/auth_check.php";
requireRole("PETUGAS");

// Ambil ID peminjaman dari URL, validasi wajib ada
$id_peminjaman = (int)($_GET["id"] ?? 0);
if (!$id_peminjaman) {
    die("ID peminjaman tidak valid!");
}

try {
    // Gunakan stored procedure untuk tolak peminjaman (konsisten dengan setujui)
    $stmt = $pdo->prepare("CALL sp_peminjaman_tolak(?, ?)");
    $stmt->execute([$id_peminjaman, $_SESSION["id_user"]]);

    // Redirect ke list dengan pesan sukses
    $_SESSION["flash"] = "Peminjaman berhasil ditolak.";
    header("Location: list.php");
    exit;
} catch (PDOException $e) {
    // Jika stored procedure tidak ada, lakukan update langsung
    try {
        $update = $pdo->prepare("UPDATE peminjaman SET status='DITOLAK' WHERE id_peminjaman=?");
        $update->execute([$id_peminjaman]);

        $_SESSION["flash"] = "Peminjaman berhasil ditolak.";
        header("Location: list.php");
        exit;
    } catch (PDOException $e2) {
        die("Gagal menolak peminjaman: " . $e2->getMessage());
    }
}
