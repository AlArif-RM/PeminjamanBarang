<?php
// petugas/booking/tolak.php
// Proses penolakan booking oleh petugas
// Mengubah status booking dari PENDING menjadi DITOLAK
require_once "../../config/auth_check.php";
requireRole("PETUGAS");

$id_booking = (int)($_GET["id"] ?? 0);
if (!$id_booking) {
    die("ID booking tidak valid!");
}

$alasan = $_POST["alasan_tolak"] ?? ($_GET["alasan"] ?? null);

try {
    $stmt = $pdo->prepare("CALL sp_booking_tolak(?, ?, ?)");
    $stmt->execute([$id_booking, $_SESSION["id_user"], $alasan]);

    header("Location: list.php?success=" . urlencode("Booking berhasil ditolak"));
    exit;
} catch (PDOException $e) {
    die("Gagal menolak booking: " . $e->getMessage());
}
