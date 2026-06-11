<?php
// user/keranjang/tambah.php
// Menambahkan alat ke keranjang (dibuat jika belum ada)

require_once "../../config/auth_check.php";
requireRole("USER");
require_once "../../config/cek_akun_aktif.php";

$id_user = $_SESSION["id_user"];

$id_katagori = (int)($_GET['id_katagori'] ?? $_POST['id_katagori'] ?? 0);
$nama_alat = trim($_GET['nama_alat'] ?? $_POST['nama_alat'] ?? '');
$jumlah      = max(1, (int)($_GET['jumlah'] ?? $_POST['jumlah'] ?? 1));

if ($id_katagori <= 0 || empty($nama_alat)) {
    $_SESSION['flash_error'] = 'Data alat tidak valid.';
    header("Location: ../alat/list.php");
    exit;
}

// Validasi kategori dan alat ada di DB
$stmtV = $pdo->prepare("SELECT COUNT(*) FROM alat WHERE id_katagori=? AND nama_alat=? AND kondisi='BAIK' AND status='tersedia'");
$stmtV->execute([$id_katagori, $nama_alat]);
if ($stmtV->fetchColumn() == 0) {
    $_SESSION['flash_error'] = 'Alat tidak tersedia saat ini.';
    header("Location: ../alat/list.php");
    exit;
}

// Cek stok fisik maksimal
$stmtFisik = $pdo->prepare("SELECT COUNT(*) FROM alat WHERE id_katagori=? AND nama_alat=? AND kondisi='BAIK' AND status='tersedia'");
$stmtFisik->execute([$id_katagori, $nama_alat]);
$stokFisik = (int)$stmtFisik->fetchColumn();
$jumlah = min($jumlah, $stokFisik);

// Ambil atau buat keranjang aktif
$stmtK = $pdo->prepare("SELECT id_keranjang FROM keranjang WHERE id_user=? ORDER BY id_keranjang DESC LIMIT 1");
$stmtK->execute([$id_user]);
$keranjang = $stmtK->fetch(PDO::FETCH_ASSOC);

if (!$keranjang) {
    $pdo->prepare("INSERT INTO keranjang (id_user) VALUES (?)")->execute([$id_user]);
    $id_keranjang = (int)$pdo->lastInsertId();
} else {
    $id_keranjang = (int)$keranjang['id_keranjang'];
}

// Cek apakah alat ini sudah ada di keranjang
$stmtExist = $pdo->prepare("SELECT id_item, jumlah FROM keranjang_item WHERE id_keranjang=? AND id_katagori=? AND nama_alat=?");
$stmtExist->execute([$id_keranjang, $id_katagori, $nama_alat]);
$existing = $stmtExist->fetch(PDO::FETCH_ASSOC);

if ($existing) {
    // Update jumlah (tidak melebihi stok fisik)
    $newJumlah = min($existing['jumlah'] + $jumlah, $stokFisik);
    $pdo->prepare("UPDATE keranjang_item SET jumlah=? WHERE id_item=?")->execute([$newJumlah, $existing['id_item']]);
    $_SESSION['flash_success'] = "Jumlah {$nama_alat} di keranjang diperbarui menjadi {$newJumlah} unit.";
} else {
    $pdo->prepare("INSERT INTO keranjang_item (id_keranjang, id_katagori, nama_alat, jumlah) VALUES (?,?,?,?)")
        ->execute([$id_keranjang, $id_katagori, $nama_alat, $jumlah]);
    $_SESSION['flash_success'] = "{$nama_alat} berhasil ditambahkan ke keranjang!";
}

header("Location: index.php");
exit;
