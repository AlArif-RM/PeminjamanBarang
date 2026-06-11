<?php
// user/peminjaman/batal.php
// Proses pembatalan peminjaman oleh warga
// Hanya peminjaman yang belum diserahkan yang bisa dibatalkan
require_once "../../config/auth_check.php";
requireRole("USER");
require_once "../../config/koneksi.php";

$id_user = $_SESSION["id_user"];
$id_peminjaman = $_GET["id"] ?? "";

if (empty($id_peminjaman)) {
    die("ID peminjaman tidak valid!");
}

// ============================
// CEK PEMINJAMAN HARUS MILIK USER
// ============================
$stmt = $pdo->prepare("
    SELECT * 
    FROM peminjaman
    WHERE id_peminjaman = ? AND id_user = ?
");
$stmt->execute([$id_peminjaman, $id_user]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die("Peminjaman tidak ditemukan atau bukan milik anda!");
}

// hanya bisa batal jika status PENDING
if ($data["status"] != "PENDING") {
    die("Peminjaman tidak bisa dibatalkan karena sudah diproses!");
}

// ============================
// PROSES BATALKAN PEMINJAMAN
// ============================
$pdo->beginTransaction();

try {

    // update status jadi DIBATALKAN
    $stmtUpdate = $pdo->prepare("
        UPDATE peminjaman 
        SET status = 'DIBATALKAN'
        WHERE id_peminjaman = ?
    ");
    $stmtUpdate->execute([$id_peminjaman]);

    // simpan log (enum tidak ada BATAL, jadi pakai TOLAK)
    $stmtLog = $pdo->prepare("
        INSERT INTO log_peminjaman (id_peminjaman, aksi, dilakukan_oleh, catatan)
        VALUES (?, 'DIBATALKAN', ?, 'User membatalkan pengajuan peminjaman')
    ");
    $stmtLog->execute([$id_peminjaman, $id_user]);

    $pdo->commit();

    header("Location: list.php?success=peminjaman_dibatalkan");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    die("Gagal membatalkan peminjaman: " . $e->getMessage());
}
