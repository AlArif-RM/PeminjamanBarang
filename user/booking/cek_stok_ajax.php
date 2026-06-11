<?php
// user/booking/cek_stok_ajax.php
// Endpoint AJAX untuk mengecek stok tersedia suatu alat secara real-time
// Dipanggil dari form buat booking saat warga memilih tanggal
require_once "../../config/auth_check.php";
requireRole("USER");

header("Content-Type: application/json");

function hitungStokTersedia($pdo, $id_katagori, $nama_alat, $mulai, $selesai)
{
    // ambil stok alat fisik yang tidak bentrok
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS stok_tersedia
        FROM alat br
        WHERE br.id_katagori = ?
        AND br.nama_alat = ?
        AND br.kondisi = 'BAIK'
        AND br.status = 'tersedia'
        AND br.id_alat NOT IN (
            SELECT db.id_alat
            FROM booking b
            JOIN detail_booking db ON b.id_booking = db.id_booking
            WHERE b.status IN ('PENDING','DISETUJUI')
            AND b.waktu_mulai < ?
            AND b.waktu_selesai > ?
        )
        AND br.id_alat NOT IN (
            SELECT dp.id_alat
            FROM peminjaman p
            JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
            WHERE p.status IN ('PENDING','DISETUJUI','DIPINJAM')
            AND p.waktu_pinjam < ?
            AND p.waktu_kembali_rencana > ?
        )
    ");
    $stmt->execute([$id_katagori, $nama_alat, $selesai, $mulai, $selesai, $mulai]);
    return (int)$stmt->fetchColumn();
}

$id_katagori = (int)($_POST["id_katagori"] ?? 0);
$nama_alat = $_POST["nama_alat"] ?? "";
$mulai = $_POST["mulai"] ?? "";
$selesai = $_POST["selesai"] ?? "";

if ($id_katagori <= 0 || empty($nama_alat) || empty($mulai) || empty($selesai)) {
    echo json_encode(["success" => false, "message" => "Data tidak lengkap"]);
    exit;
}

$stok = hitungStokTersedia($pdo, $id_katagori, $nama_alat, $mulai, $selesai);

echo json_encode([
    "success" => true,
    "stok" => $stok
]);
