<?php
// config/cek_akun_aktif.php
// Panggil setelah auth_check. Returns array info status user.

function cekStatusAkun($pdo, $id_user) {
    // Ambil status dan tanggal blokir
    $stmt = $pdo->prepare("SELECT status, blokir_sampai FROM users WHERE id_user=?");
    $stmt->execute([$id_user]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) return ['aktif' => false, 'alasan' => 'Akun tidak ditemukan.'];

    // Hitung sisa denda lewat stored function
    $stmtSisa = $pdo->prepare("SELECT fn_sisa_denda_user(?) AS sisa");
    $stmtSisa->execute([$id_user]);
    $sisaDenda = (int)($stmtSisa->fetch(PDO::FETCH_ASSOC)['sisa'] ?? 0);

    // Cek aktif lewat stored function
    $stmtAktif = $pdo->prepare("SELECT fn_is_user_aktif(?) AS aktif");
    $stmtAktif->execute([$id_user]);
    $isAktif = (int)($stmtAktif->fetch(PDO::FETCH_ASSOC)['aktif'] ?? 0) === 1;

    if ($isAktif) {
        return ['aktif' => true];
    }

    // Bangun pesan alasan blokir
    $pesanBlokir = 'Akun Anda diblokir.';
    $today = date('Y-m-d');

    if ($user['blokir_sampai'] && $user['blokir_sampai'] > $today && $sisaDenda > 0) {
        $pesanBlokir .= ' Blokir tercatat sampai <strong>' . date('d M Y', strtotime($user['blokir_sampai'])) . '</strong>.';
    }

    if ($sisaDenda > 0) {
        $pesanBlokir .= ' Anda masih memiliki <strong>' . $sisaDenda . ' tagihan denda</strong> yang belum lunas.';
    }

    $pesanBlokir .= ' Selesaikan semua denda agar akun otomatis aktif kembali dan dapat melakukan booking atau peminjaman.';

    return ['aktif' => false, 'alasan' => $pesanBlokir, 'blokir_sampai' => $user['blokir_sampai'], 'sisa_denda' => $sisaDenda];
}
