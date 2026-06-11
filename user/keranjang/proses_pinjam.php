<?php
// user/keranjang/proses_pinjam.php
// Submit peminjaman dari keranjang (panggil stored procedure)

require_once "../../config/auth_check.php";
requireRole("USER");
require_once "../../config/cek_akun_aktif.php";

$id_user    = $_SESSION["id_user"];
$statusAkun = cekStatusAkun($pdo, $id_user);

if (!$statusAkun['aktif']) {
    $_SESSION['flash_error'] = $statusAkun['alasan'];
    header("Location: index.php"); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php"); exit;
}
requireCsrfToken();

$id_keranjang = (int)($_POST['id_keranjang'] ?? 0);
$tipe_durasi  = $_POST['tipe_durasi'] ?? 'JAM';
$durasi       = max(1, (int)($_POST['durasi'] ?? 1));

if ($id_keranjang <= 0) {
    $_SESSION['flash_error'] = 'Keranjang tidak valid.';
    header("Location: index.php"); exit;
}

// Pastikan keranjang milik user
$stmtK = $pdo->prepare("SELECT id_keranjang FROM keranjang WHERE id_keranjang=? AND id_user=?");
$stmtK->execute([$id_keranjang, $id_user]);
if (!$stmtK->fetch()) {
    $_SESSION['flash_error'] = 'Keranjang tidak ditemukan.';
    header("Location: index.php"); exit;
}

// Pastikan ada item
$stmtC = $pdo->prepare("SELECT COUNT(*) FROM keranjang_item WHERE id_keranjang=?");
$stmtC->execute([$id_keranjang]);
if ((int)$stmtC->fetchColumn() === 0) {
    $_SESSION['flash_error'] = 'Keranjang kosong.';
    header("Location: index.php"); exit;
}

// Hitung waktu
$mulai  = date("Y-m-d H:i:s");
if ($tipe_durasi === 'JAM') {
    $selesai = date("Y-m-d H:i:s", strtotime("+{$durasi} hour"));
} else {
    $selesai = date("Y-m-d H:i:s", strtotime("+{$durasi} day"));
}

// Validasi 7 hari
$diffHari = (strtotime($selesai) - strtotime($mulai)) / 86400;
if ($diffHari > 7) {
    $_SESSION['flash_error'] = 'Batas maksimal peminjaman adalah 7 hari. Durasi yang Anda masukkan melebihi batas.';
    header("Location: index.php"); exit;
}

// Panggil stored procedure
try {
    $stmt = $pdo->prepare("CALL sp_submit_pinjam_keranjang(?, ?, ?, ?, ?, @out_id, @out_err)");
    $stmt->execute([$id_keranjang, $id_user, $tipe_durasi, $mulai, $selesai]);
    $stmt->closeCursor();

    $res = $pdo->query("SELECT @out_id AS id_peminjaman, @out_err AS error_msg")->fetch(PDO::FETCH_ASSOC);

    if (!empty($res['error_msg'])) {
        $_SESSION['flash_error'] = $res['error_msg'];
        header("Location: index.php"); exit;
    }

    $id_peminjaman = (int)$res['id_peminjaman'];
    $_SESSION['flash_success'] = "Peminjaman #P{$id_peminjaman} berhasil diajukan! Menunggu persetujuan petugas.";
    header("Location: ../peminjaman/list.php?success=1"); exit;

} catch (PDOException $e) {
    // Tangkap SIGNAL dari SP
    $msg = $e->getMessage();
    // Cek stok tidak cukup - parse pesan
    preg_match('/Stok tidak cukup.*$/i', $msg, $m);
    $_SESSION['flash_error'] = $m[0] ?? 'Gagal mengajukan peminjaman: ' . $msg;
    header("Location: index.php"); exit;
}
