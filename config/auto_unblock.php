<?php
// config/auto_unblock.php
// ─────────────────────────────────────────────────────────────────────────────
// File ini dijalankan otomatis setiap kali halaman dimuat.
// Tugasnya:
//   1. Membuka blokir user yang semua dendanya sudah lunas
//   2. Meng-expire booking yang melewati batas waktu
//   3. Meng-expire peminjaman PENDING yang sudah > 30 menit (otomatis)
// ─────────────────────────────────────────────────────────────────────────────

require_once "koneksi.php";

// Muat file auto_expired yang berisi fungsi autoExpiredBooking & autoExpiredPeminjaman
require_once "auto_expired.php";

// ─── FUNGSI AUTO UNBLOCK USER ─────────────────────────────────────────────────
// Memeriksa apakah user yang sedang diblokir bisa dibuka blokirnya
// Syarat: tidak ada denda yang belum lunas
// ─────────────────────────────────────────────────────────────────────────────
function autoUnblockUser($pdo, $id_user) {
    // Ambil data status dan tanggal blokir user
    $stmt = $pdo->prepare("SELECT status, blokir_sampai FROM users WHERE id_user=?");
    $stmt->execute([$id_user]);
    $user = $stmt->fetch();

    // Jika user tidak ditemukan, keluar
    if (!$user) return false;

    // Jika user tidak sedang diblokir, tidak perlu proses apapun
    if ($user["status"] != STATUS_BLOKIR) return false;

    // Periksa apakah user masih punya denda yang belum lunas
    $stmtDenda = $pdo->prepare("
        SELECT COUNT(*) FROM denda d
        WHERE d.status = 'BELUM_LUNAS'
        AND EXISTS (
            SELECT 1 FROM detail_peminjaman dp
            JOIN peminjaman p ON dp.id_peminjaman=p.id_peminjaman
            WHERE dp.id_detail=d.id_detail AND p.id_user=?
        )
    ");
    $stmtDenda->execute([$id_user]);

    // Jika masih ada denda belum lunas, jangan buka blokir
    if ($stmtDenda->fetchColumn() > 0) return false;

    // Semua syarat terpenuhi: buka blokir user dan hapus tanggal blokir
    $pdo->prepare("UPDATE users SET status=?, blokir_sampai=NULL WHERE id_user=?")
        ->execute([STATUS_AKTIF, $id_user]);

    return true;
}

// ─── JALANKAN AUTO EXPIRED SETIAP REQUEST ────────────────────────────────────

// [1] Auto expire booking yang melewati batas waktu
autoExpiredBooking($pdo);

// [2] Auto expire peminjaman PENDING yang sudah lebih dari 30 menit
//     Status peminjaman → EXPIRED, alat dikembalikan → tersedia
autoExpiredPeminjaman($pdo);
