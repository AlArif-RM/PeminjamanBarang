<?php
// user/keranjang/proses_booking.php
// Submit booking dari keranjang (panggil stored procedure)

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
$tipe_durasi  = strtoupper($_POST['tipe_durasi'] ?? 'HARI');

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

// Parse waktu berdasarkan tipe
$error = '';
$mulai = $selesai = $tanggal_booking = '';

if ($tipe_durasi === 'HARI') {
    $tgl_mulai   = $_POST['tgl_mulai']   ?? '';
    $tgl_selesai = $_POST['tgl_selesai'] ?? '';
    if (empty($tgl_mulai) || empty($tgl_selesai)) {
        $error = 'Tanggal mulai dan selesai wajib diisi.';
    } else {
        $mulai           = $tgl_mulai   . ' 00:00:00';
        $selesai         = $tgl_selesai . ' 23:59:59';
        $tanggal_booking = $tgl_mulai;
    }
} else {
    $tgl      = $_POST['tgl_jam']    ?? '';
    $jam_mula = $_POST['jam_mulai']  ?? '';
    $jam_sel  = $_POST['jam_selesai'] ?? '';
    if (empty($tgl) || empty($jam_mula) || empty($jam_sel)) {
        $error = 'Tanggal dan jam wajib diisi.';
    } else {
        $mulai           = $tgl . ' ' . $jam_mula . ':00';
        $selesai         = $tgl . ' ' . $jam_sel  . ':00';
        $tanggal_booking = $tgl;
    }
}

if (!empty($error)) {
    $_SESSION['flash_error'] = $error;
    header("Location: index.php"); exit;
}

// Validasi waktu
if (strtotime($selesai) <= strtotime($mulai)) {
    $_SESSION['flash_error'] = 'Waktu selesai harus setelah waktu mulai.';
    header("Location: index.php"); exit;
}

// Validasi 7 hari
$diffHari = (strtotime($selesai) - strtotime($mulai)) / 86400;
if ($diffHari > 7) {
    $_SESSION['flash_error'] = 'Batas maksimal booking adalah 7 hari. Durasi yang Anda masukkan melebihi batas.';
    header("Location: index.php"); exit;
}

// Cek tidak boleh booking di masa lalu
if (strtotime($mulai) < time() - 300) { // toleransi 5 menit
    $_SESSION['flash_error'] = 'Waktu mulai tidak boleh di masa lalu.';
    header("Location: index.php"); exit;
}

// Panggil stored procedure
try {
    $stmt = $pdo->prepare("CALL sp_submit_booking_keranjang(?, ?, ?, ?, ?, ?, @out_id, @out_err)");
    $stmt->execute([$id_keranjang, $id_user, $tipe_durasi, $tanggal_booking, $mulai, $selesai]);
    $stmt->closeCursor();

    $res = $pdo->query("SELECT @out_id AS id_booking, @out_err AS error_msg")->fetch(PDO::FETCH_ASSOC);

    if (!empty($res['error_msg'])) {
        $_SESSION['flash_error'] = $res['error_msg'];
        header("Location: index.php"); exit;
    }

    $id_booking = (int)$res['id_booking'];
    $_SESSION['flash_success'] = "Booking #B{$id_booking} berhasil diajukan! Menunggu persetujuan petugas.";
    header("Location: ../booking/list.php?success=1"); exit;

} catch (PDOException $e) {
    $msg = $e->getMessage();
    preg_match('/Stok tidak cukup.*$/i', $msg, $m);
    $_SESSION['flash_error'] = $m[0] ?? 'Gagal booking: ' . $msg;
    header("Location: index.php"); exit;
}
