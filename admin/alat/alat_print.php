<?php
require_once "../../config/auth_check.php";
requireRole("ADMIN");

// ============================
// FILTER INPUT
// ============================
$search = $_GET["search"] ?? "";
$kategori = $_GET["kategori"] ?? "";

// ============================
// QUERY DATA ALAT (DITUMPUK)
// ============================
$sql = "
    SELECT 
        b.id_katagori,
        k.nm_katagori,
        b.nama_alat,
        b.harga_alat,

        COUNT(*) AS stok_total,
        SUM(CASE WHEN b.kondisi='BAIK' AND b.status='tersedia' THEN 1 ELSE 0 END) AS stok_tersedia

    FROM alat b
    JOIN katagori k ON b.id_katagori = k.id_katagori
    WHERE 1
";

$params = [];

if (!empty($search)) {
    $sql .= " AND b.nama_alat LIKE ? ";
    $params[] = "%$search%";
}

if (!empty($kategori)) {
    $sql .= " AND b.id_katagori = ? ";
    $params[] = $kategori;
}

$sql .= "
    GROUP BY b.id_katagori, b.nama_alat, b.harga_alat
    ORDER BY k.nm_katagori ASC, b.nama_alat ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$dataAlat = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Print Data Alat</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap-mini.css">

    <style>
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body class="bg-white">

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <h4 class="fw-bold">Laporan Data Alat</h4>
        <button onclick="window.print()" class="btn btn-success">
            Print
        </button>
    </div>

    <p><b>Filter:</b>
        Nama Alat = <?= ($search != "") ? htmlspecialchars($search) : "Semua"; ?> |
        Kategori = <?= ($kategori != "") ? htmlspecialchars($kategori) : "Semua"; ?>
    </p>

    <table class="table table-bordered table-hover align-middle">
        <thead class="table-dark text-center">
            <tr>
                <th>No</th>
                <th>Kategori</th>
                <th>Nama Alat</th>
                <th>Harga</th>
                <th>Stok Total</th>
                <th>Stok Tersedia</th>
            </tr>
        </thead>

        <tbody>
            <?php if(count($dataAlat) == 0): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted">
                        Data alat tidak ditemukan
                    </td>
                </tr>
            <?php endif; ?>

            <?php $no = 1; ?>
            <?php foreach($dataAlat as $b): ?>
                <tr>
                    <td class="text-center"><?= $no++; ?></td>
                    <td><?= htmlspecialchars($b["nm_katagori"]); ?></td>
                    <td><?= htmlspecialchars($b["nama_alat"]); ?></td>
                    <td class="text-end">Rp <?= number_format($b["harga_alat"], 0, ',', '.'); ?></td>
                    <td class="text-center fw-bold"><?= $b["stok_total"]; ?></td>
                    <td class="text-center text-success fw-bold"><?= $b["stok_tersedia"]; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>

    </table>

</div>

</body>
</html>
