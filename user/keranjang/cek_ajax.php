<?php
// user/keranjang/cek_ajax.php
// Endpoint AJAX: cek stok semua item keranjang pada rentang waktu

require_once "../../config/auth_check.php";
requireRole("USER");

header('Content-Type: application/json');

$id_keranjang = (int)($_POST['id_keranjang'] ?? 0);
$mulai        = trim($_POST['mulai']   ?? '');
$selesai      = trim($_POST['selesai'] ?? '');
$id_user      = $_SESSION['id_user'];

if ($id_keranjang <= 0 || empty($mulai) || empty($selesai)) {
    echo json_encode(['error' => 'Parameter tidak lengkap.']);
    exit;
}

// Validasi keranjang milik user
$stmtK = $pdo->prepare("SELECT id_keranjang FROM keranjang WHERE id_keranjang=? AND id_user=?");
$stmtK->execute([$id_keranjang, $id_user]);
if (!$stmtK->fetch()) {
    echo json_encode(['error' => 'Keranjang tidak ditemukan.']);
    exit;
}

// Validasi waktu
if (strtotime($selesai) <= strtotime($mulai)) {
    echo json_encode(['error' => 'Waktu selesai harus setelah waktu mulai.']);
    exit;
}

// Validasi batas 7 hari
$diffHari = (strtotime($selesai) - strtotime($mulai)) / 86400;
if ($diffHari > 7) {
    echo json_encode(['error' => 'Batas maksimal peminjaman/booking adalah 7 hari.']);
    exit;
}

// Ambil items keranjang
$stmtI = $pdo->prepare("
    SELECT ki.id_item, ki.id_katagori, ki.nama_alat, ki.jumlah
    FROM keranjang_item ki
    WHERE ki.id_keranjang = ?
");
$stmtI->execute([$id_keranjang]);
$items = $stmtI->fetchAll(PDO::FETCH_ASSOC);

if (empty($items)) {
    echo json_encode(['error' => 'Keranjang kosong.']);
    exit;
}

// Hitung stok tersedia per item menggunakan function DB
$result = [];
$allOk  = true;

foreach ($items as $item) {
    $stmtS = $pdo->prepare("SELECT fn_stok_tersedia(?, ?, ?, ?) AS stok");
    $stmtS->execute([$item['id_katagori'], $item['nama_alat'], $mulai, $selesai]);
    $stok = (int)$stmtS->fetchColumn();

    $ok = $stok >= $item['jumlah'];
    if (!$ok) $allOk = false;

    $result[] = [
        'id_item'       => (int)$item['id_item'],
        'nama_alat'   => $item['nama_alat'],
        'jumlah_minta'  => (int)$item['jumlah'],
        'stok_tersedia' => $stok,
        'ok'            => $ok,
    ];
}

echo json_encode([
    'success' => true,
    'all_ok'  => $allOk,
    'items'   => $result,
]);
