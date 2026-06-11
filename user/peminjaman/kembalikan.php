<?php
// user/peminjaman/kembalikan.php
// Proses pengajuan pengembalian alat oleh warga
// Warga mengkonfirmasi bahwa alat sudah dikembalikan ke kantor desa
require_once "../../config/auth_check.php";
requireRole("USER");

$id_user = $_SESSION["id_user"];
$id_peminjaman = $_GET["id"] ?? null;

if (!$id_peminjaman) {
    die("ID tidak valid!");
}

// ============================
// CEK DATA PEMINJAMAN
// ============================
$stmt = $pdo->prepare("
    SELECT *
    FROM peminjaman
    WHERE id_peminjaman = ? 
    AND id_user = ?
");
$stmt->execute([$id_peminjaman, $id_user]);
$peminjaman = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$peminjaman) {
    die("Data tidak ditemukan!");
}

if (!in_array($peminjaman["status"], ["DIPINJAM"])) {
    die("Peminjaman tidak bisa dikembalikan!");
}

try {

    $pdo->beginTransaction();

    // ============================
    // UPDATE SEMUA DETAIL
    // ============================
    $stmtDetail = $pdo->prepare("
        UPDATE detail_peminjaman
        SET 
            status_pengembalian = 'DIAJUKAN',
            status_alat = 'NORMAL'
        WHERE id_peminjaman = ?
    ");
    $stmtDetail->execute([$id_peminjaman]);

    // ============================
    // UPDATE STATUS PEMINJAMAN
    // ============================
    $stmtPem = $pdo->prepare("
        UPDATE peminjaman
        SET status = 'MENUNGGU_KONFIRMASI_KEMBALI',
            waktu_kembali_asli = NOW()
        WHERE id_peminjaman = ?
    ");
    $stmtPem->execute([$id_peminjaman]);

    // ============================
    // LOG
    // ============================
    $stmtLog = $pdo->prepare("
        INSERT INTO log_peminjaman
        (id_peminjaman, aksi, dilakukan_oleh, catatan)
        VALUES (?, 'KEMBALI', ?, 'User mengajukan pengembalian semua alat')
    ");
    $stmtLog->execute([$id_peminjaman, $id_user]);

    $pdo->commit();

    header("Location: list.php?success=Pengembalian berhasil diajukan");
    exit;

} catch (Exception $e) {

    $pdo->rollBack();
    die("Gagal memproses pengembalian: " . $e->getMessage());
}