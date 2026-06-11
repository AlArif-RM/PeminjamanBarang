<?php
// petugas/peminjaman/detail.php
// Halaman detail satu peminjaman – menampilkan info warga, alat, dan riwayat aksi
// Petugas menyerahkan atau menerima pengembalian alat dari halaman ini
require_once "../../config/auth_check.php";
requireRole("PETUGAS");
require_once "../../config/koneksi.php";

$id_user = $_SESSION["id_user"];
$id_peminjaman = $_GET["id"] ?? "";

if (empty($id_peminjaman)) {
    die("ID Peminjaman tidak valid!");
}

// ============================
// AMBIL DATA PEMINJAMAN (HARUS MILIK USER)
// ============================
$stmt = $pdo->prepare("
    SELECT *
    FROM peminjaman
    WHERE id_peminjaman = ? 
");
$stmt->execute([$id_peminjaman]);
$peminjaman = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$peminjaman) {
    die("Peminjaman tidak ditemukan atau bukan milik anda!");
}

// ============================
// AMBIL DETAIL ALAT + KATEGORI
// ============================
$stmtDetail = $pdo->prepare("
    SELECT dp.id_alat, br.nama_alat, br.kondisi, k.nm_katagori
    FROM detail_peminjaman dp
    JOIN alat br ON dp.id_alat = br.id_alat
    JOIN katagori k ON br.id_katagori = k.id_katagori
    WHERE dp.id_peminjaman = ?
");
$stmtDetail->execute([$id_peminjaman]);
$detailAlat = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

// ============================
// AMBIL NAMA ALAT & KATEGORI UNTUK HEADER
// ============================
$nm_katagori = $detailAlat[0]["nm_katagori"] ?? "-";
$nama_alat = $detailAlat[0]["nama_alat"] ?? "-";

// ============================
// AMBIL LOG PEMINJAMAN + USERNAME
// ============================
$stmtLog = $pdo->prepare("
    SELECT lp.*, u.username
    FROM log_peminjaman lp
    JOIN users u ON lp.dilakukan_oleh = u.id_user
    WHERE lp.id_peminjaman = ?
    ORDER BY lp.waktu DESC
");
$stmtLog->execute([$id_peminjaman]);
$logs = $stmtLog->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Peminjaman</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap-mini.css">
    <link rel="stylesheet" href="../../assets/css/bootstrap-icons-offline.css">

    <style>
        .badge-status {
            padding: 6px 10px;
            border-radius: 8px;
            color: white;
            font-size: 12px;
        }
        .PENDING { background: orange; }
        .DISETUJUI { background: green; }
        .DITOLAK { background: red; }
        .DIPINJAM { background: blue; }
        .SELESAI { background: gray; }
        .BERMASALAH { background: black; }
      @media print { .no-print { display: none !important; } body { background: white !important; } .print-header { display: block !important; } }
  .print-header { display: none; text-align: center; margin-bottom: 20px; }
</style>
</head>

<body class="bg-light">

<div class="container py-4">
<div class="print-header"><h2>Detail Peminjaman - SiPinjam Desa</h2><p>Dicetak: <?= date("d/m/Y H:i") ?></p></div>

    <h4 class="fw-bold mb-3">Detail Peminjaman</h4>

    <div class="d-flex gap-2 mb-3 no-print"><a href="list.php" class="btn btn-secondary">← Kembali</a><button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer-fill"></i> Print</button></div>

    <!-- CARD DETAIL PEMINJAMAN -->
    <div class="card shadow-sm border-0 rounded-4 mb-4">
        <div class="card-body">

            <h5 class="fw-bold mb-3">Informasi Peminjaman</h5>

            <table class="table table-bordered">
                <tr>
                    <th width="200">ID Peminjaman</th>
                    <td><?= $peminjaman["id_peminjaman"]; ?></td>
                </tr>
                <tr>
                    <th>Kategori</th>
                    <td><?= htmlspecialchars($nm_katagori); ?></td>
                </tr>
                <tr>
                    <th>Nama Alat</th>
                    <td><?= htmlspecialchars($nama_alat); ?></td>
                </tr>
                <tr>
                    <th>Tanggal Pengajuan</th>
                    <td><?= $peminjaman["tanggal_pengajuan"] ?? "-"; ?></td>
                </tr>
                <tr>
                    <th>Waktu Pinjam</th>
                    <td><?= $peminjaman["waktu_pinjam"] ?? "-"; ?></td>
                </tr>
                <tr>
                    <th>Waktu Kembali (Rencana)</th>
                    <td><?= $peminjaman["waktu_kembali_rencana"] ?? "-"; ?></td>
                </tr>
                <tr>
                    <th>Waktu Kembali (Realisasi)</th>
                    <td><?= $peminjaman["waktu_kembali_asli"] ?? "-"; ?></td>
                </tr>
                <tr>
                    <th>Tipe Durasi</th>
                    <td><?= $peminjaman["tipe_durasi"] ?? "-"; ?></td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td>
                        <span class="badge-status <?= $peminjaman["status"]; ?>">
                            <?= $peminjaman["status"]; ?>
                        </span>
                    </td>
                </tr>
            </table>

        </div>
    </div>

    <!-- CARD DETAIL ALAT -->
    <div class="card shadow-sm border-0 rounded-4 mb-4">
        <div class="card-body">

            <h5 class="fw-bold mb-3">Alat yang Dipinjam</h5>

            <table class="table table-striped table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>No</th>
                        <th>ID Alat</th>
                        <th>Nama Alat</th>
                        <th>Kategori</th>
                        <th>Kondisi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($detailAlat) > 0): ?>
                        <?php $no=1; foreach($detailAlat as $d): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= $d["id_alat"]; ?></td>
                                <td><?= htmlspecialchars($d["nama_alat"]); ?></td>
                                <td><?= htmlspecialchars($d["nm_katagori"]); ?></td>
                                <td><?= $d["kondisi"]; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">Tidak ada alat detail</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        </div>
    </div>

    <!-- CARD LOG PEMINJAMAN -->
    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-body">

            <h5 class="fw-bold mb-3">Riwayat Log Peminjaman</h5>

            <table class="table table-bordered table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>No</th>
                        <th>Aksi</th>
                        <th>Dilakukan Oleh</th>
                        <th>Waktu</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($logs) > 0): ?>
                        <?php $no=1; foreach($logs as $lg): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= $lg["aksi"]; ?></td>
                                <td><?= htmlspecialchars($lg["username"]); ?></td>
                                <td><?= $lg["waktu"]; ?></td>
                                <td><?= htmlspecialchars($lg["catatan"] ?? "-"); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">Belum ada log</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        </div>
    </div>

</div>

</body>
</html>
