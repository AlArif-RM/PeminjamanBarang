<?php
// petugas/denda/detail.php
// Halaman detail satu tagihan denda beserta bukti pembayaran yang diunggah warga
// Petugas dapat menyetujui atau menolak bukti pembayaran dari sini
require_once "../../config/auth_check.php";
requireRole("PETUGAS");

if (!isset($_GET["id"])) {
    die("ID Denda tidak ditemukan.");
}

$id_denda = $_GET["id"];

// ============================
// DETAIL DENDA
// ============================
$sql = "
SELECT 
    d.*,
    u.username,
    br.nama_alat,
    p.id_peminjaman
FROM denda d
JOIN detail_peminjaman dp ON d.id_detail = dp.id_detail
JOIN peminjaman p ON dp.id_peminjaman = p.id_peminjaman
JOIN users u ON p.id_user = u.id_user
JOIN alat br ON dp.id_alat = br.id_alat
WHERE d.id_denda = ?
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id_denda]);
$denda = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$denda) {
    die("Data denda tidak ditemukan.");
}

// ============================
// LOG DENDA (JOIN USERS)
// ============================
$logSql = "
SELECT 
    ld.*,
    p.username AS nama_petugas
FROM log_denda ld
LEFT JOIN users p ON ld.id_petugas = p.id_user
WHERE ld.id_denda = ?
ORDER BY ld.id_log_denda DESC
";

$stmtLog = $pdo->prepare($logSql);
$stmtLog->execute([$id_denda]);
$logs = $stmtLog->fetchAll(PDO::FETCH_ASSOC);

// ============================
// DATA PEMBAYARAN
// ============================
$pembayaran = []; // WAJIB ADA

if ($denda["status"] == "LUNAS") {

    $sqlBayar = "
    SELECT *
    FROM pembayaran_denda
    WHERE id_denda = ?
    ORDER BY id_bayar DESC
    ";

    $stmtBayar = $pdo->prepare($sqlBayar);
    $stmtBayar->execute([$id_denda]);
    $pembayaran = $stmtBayar->fetchAll(PDO::FETCH_ASSOC);
}

?>


<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Detail Denda</title>
<link rel="stylesheet" href="../../assets/css/bootstrap-mini.css">
    <link rel="stylesheet" href="../../assets/css/bootstrap-icons-offline.css">
<style>
  @media print { .no-print { display: none !important; } body { background: white !important; } .print-header { display: block !important; } }
  .print-header { display: none; text-align: center; margin-bottom: 20px; }
</style>
</head>
<body class="bg-light">

<div class="container py-4">
<div class="print-header"><h2>Detail Denda - SiPinjam Desa</h2><p>Dicetak: <?= date("d/m/Y H:i") ?></p></div>

<h4 class="fw-bold mb-3">Detail Denda #<?= $denda["id_denda"]; ?></h4>

<div class="card mb-4">
<div class="card-body">

<table class="table table-bordered">
<tr>
    <th width="200">Username</th>
    <td><?= htmlspecialchars($denda["username"]); ?></td>
</tr>
<tr>
    <th>ID Peminjaman</th>
    <td><?= $denda["id_peminjaman"]; ?></td>
</tr>
<tr>
    <th>Alat</th>
    <td><?= htmlspecialchars($denda["nama_alat"]); ?></td>
</tr>
<tr>
    <th>Jenis Denda</th>
    <td>
        <span class="badge bg-warning text-dark">
            <?= $denda["jenis"]; ?>
        </span>
    </td>
</tr>
<tr>
    <th>Jumlah Denda</th>
    <td>Rp <?= number_format($denda["jumlah_denda"],0,",","."); ?></td>
</tr>
<tr>
    <th>Status</th>
    <td>
        <span class="badge <?= $denda["status"]=="LUNAS"?"bg-success":"bg-danger"; ?>">
            <?= $denda["status"]; ?>
        </span>
    </td>
</tr>
</table>

</div>
</div>

<!-- ============================ -->
<!-- LOG DENDA -->
<!-- ============================ -->

<h5 class="fw-bold">Log Denda</h5>

<div class="card">
<div class="card-body">

<table class="table table-striped table-bordered">
<thead class="table-dark">
<tr>
<th>ID Log</th>
<th>dibuat oleh</th>
<th>Keterangan</th>
<th>Tanggal</th>
</tr>
</thead>
<tbody>

<?php if(count($logs) == 0): ?>
<tr>
<td colspan="3" class="text-center">Belum ada log</td>
</tr>
<?php endif; ?>

<?php foreach($logs as $log): ?>
<tr>
<td><?= $log["id_log_denda"]; ?></td>
<td><?= htmlspecialchars($log["nama_petugas"]); ?></td>
<td><?= htmlspecialchars($log["keterangan"]); ?></td>
<td><?= $log["waktu"] ?? "-"; ?></td>
</tr>
<?php endforeach; ?>

</tbody>
</table>

</div>
</div>
<?php if ($denda["status"] == "LUNAS"): ?>

<h5 class="fw-bold mt-4">Bukti Pembayaran</h5>

<div class="card">
<div class="card-body">

<table class="table table-bordered table-striped">
<thead class="table-dark">
<tr>
<th>ID Bayar</th>
<th>Jumlah</th>
<th>Tanggal</th>
<th>Metode</th>
<th>Bukti</th>
</tr>
</thead>
<tbody>

<?php if(count($pembayaran) == 0): ?>
<tr>
<td colspan="5" class="text-center">Tidak ada data pembayaran</td>
</tr>
<?php endif; ?>

<?php foreach($pembayaran as $bayar): ?>
<tr>
<td><?= $bayar["id_bayar"]; ?></td>
<td>Rp <?= number_format($bayar["jumlah_bayar"],0,",","."); ?></td>
<td><?= $bayar["tanggal_bayar"]; ?></td>
<td>
<span class="badge bg-info">
<?= $bayar["metode"]; ?>
</span>
</td>
<td>

<?php if (!empty($bayar["bukti"])): ?>
    <img src="../../upload/bukti_denda/<?= $bayar["bukti"]; ?>" 
         width="100"
         class="img-thumbnail"
         style="cursor:pointer"
         onclick="window.open(this.src)">
<?php else: ?>
    <span class="text-muted">Tidak ada bukti</span>
<?php endif; ?>

</td>
</tr>
<?php endforeach; ?>

</tbody>
</table>

</div>
</div>

<?php endif; ?>
<div class="d-flex gap-2 mt-3 no-print"><a href="list.php" class="btn btn-secondary">Kembali</a><button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer-fill"></i> Print</button></div>

</div>
</body>
</html>