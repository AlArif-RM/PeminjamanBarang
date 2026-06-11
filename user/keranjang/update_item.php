<?php
// user/keranjang/update_item.php
require_once "../../config/auth_check.php";
requireRole("USER");

requireCsrfToken();

$id_user = $_SESSION["id_user"];
$id_item = (int)($_POST['id_item'] ?? 0);
$jumlah  = max(1, (int)($_POST['jumlah'] ?? 1));

if ($id_item > 0) {
    // Pastikan item milik user
    $stmt = $pdo->prepare("
        SELECT ki.id_item, ki.id_katagori, ki.nama_alat
        FROM keranjang_item ki
        JOIN keranjang k ON ki.id_keranjang = k.id_keranjang
        WHERE ki.id_item = ? AND k.id_user = ?
    ");
    $stmt->execute([$id_item, $id_user]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($item) {
        // Cek stok fisik max
        $stmtF = $pdo->prepare("SELECT COUNT(*) FROM alat WHERE id_katagori=? AND nama_alat=? AND kondisi='BAIK' AND status='tersedia'");
        $stmtF->execute([$item['id_katagori'], $item['nama_alat']]);
        $stokFisik = (int)$stmtF->fetchColumn();
        $jumlah = min($jumlah, max(1, $stokFisik));

        $pdo->prepare("UPDATE keranjang_item SET jumlah=? WHERE id_item=?")->execute([$jumlah, $id_item]);
    }
}

header("Location: index.php");
exit;
