<?php
// petugas/booking/setujui.php
// Proses persetujuan booking oleh petugas
// Mengubah status booking dari PENDING menjadi DISETUJUI
require_once "../../config/auth_check.php";
requireRole("PETUGAS");

$id_booking = (int)($_GET["id"] ?? 0);
if (!$id_booking) {
    die("ID booking tidak valid!");
}

try {
    // Gunakan stored procedure (lebih aman karena transaksi di-handle di DB)
    $stmt = $pdo->prepare("CALL sp_booking_setujui(?, ?)");
    $stmt->execute([$id_booking, $_SESSION["id_user"]]);

    header("Location: list.php?success=" . urlencode("Booking berhasil disetujui"));
    exit;
} catch (PDOException $e) {
    // Pesan SIGNAL dari MySQL akan masuk ke sini
    die("Gagal menyetujui booking: " . $e->getMessage());
}
