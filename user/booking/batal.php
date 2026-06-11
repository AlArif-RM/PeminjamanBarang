<?php
// user/booking/batal.php
// Proses pembatalan booking oleh warga
// Hanya booking berstatus PENDING yang bisa dibatalkan
require_once "../../config/auth_check.php";
requireRole("USER");
require_once "../../config/koneksi.php";

$id_user = $_SESSION["id_user"];
$id_booking = $_GET["id"] ?? "";

if (empty($id_booking)) {
    die("ID Booking tidak valid!");
}

// cek booking milik user
$stmt = $pdo->prepare("SELECT * FROM booking WHERE id_booking = ? AND id_user = ?");
$stmt->execute([$id_booking, $id_user]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    die("Booking tidak ditemukan atau bukan milik anda!");
}

// hanya bisa batal jika status PENDING atau DISETUJUI
if ($booking["status"] != "PENDING" && $booking["status"] != "DISETUJUI") {
    die("Booking tidak bisa dibatalkan karena status bukan PENDING atau DISETUJUI!");
}

// update status booking jadi DIBATALKAN
$stmtUpdate = $pdo->prepare("UPDATE booking SET status = 'DIBATALKAN' WHERE id_booking = ?");
$stmtUpdate->execute([$id_booking]);

// update status alat kembali ke tersedia
$stmtAlat = $pdo->prepare("SELECT id_alat FROM detail_booking WHERE id_booking = ?");
$stmtAlat->execute([$id_booking]);
$alatList = $stmtAlat->fetchAll(PDO::FETCH_ASSOC);
foreach ($alatList as $b) {
    $pdo->prepare("UPDATE alat SET status = 'tersedia' WHERE id_alat = ?")->execute([$b['id_alat']]);
}

// insert log booking
$stmtLog = $pdo->prepare("
    INSERT INTO log_booking (id_booking, aksi, dilakukan_oleh, catatan)
    VALUES (?, 'BATAL', ?, ?)
");
$stmtLog->execute([
    $id_booking,
    $id_user,
    "Booking dibatalkan oleh user"
]);

header("Location: list.php?msg=Booking berhasil dibatalkan");
exit;
