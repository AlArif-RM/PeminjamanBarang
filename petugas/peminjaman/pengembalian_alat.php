<?php
// petugas/peminjaman/pengembalian_alat.php
// Proses pengembalian alat dari peminjam ke petugas
// Jika terlambat, sistem otomatis membuat tagihan denda
require_once "../../config/auth_check.php";
requireRole("PETUGAS");

$search_id = $_GET["search_id"] ?? "";
$search_kondisi = $_GET["search_kondisi"] ?? "";

$sql = "
SELECT 
    p.id_peminjaman, u.username, dp.id_detail, dp.status_alat, dp.catatan_alat,
    br.nama_alat, br.harga_alat
FROM peminjaman p
JOIN users u ON p.id_user = u.id_user
JOIN detail_peminjaman dp ON p.id_peminjaman = dp.id_peminjaman
JOIN alat br ON dp.id_alat = br.id_alat
WHERE p.status = 'MENUNGGU_KONFIRMASI_KEMBALI'
AND dp.status_pengembalian = 'DIAJUKAN'
";

$params = [];

if (!empty($search_id)) {
    $sql .= " AND (p.id_peminjaman LIKE ? OR dp.id_detail LIKE ?)";
    $params[] = "%$search_id%";
    $params[] = "%$search_id%";
}

if (!empty($search_kondisi)) {
    $sql .= " AND dp.status_alat = ?";
    $params[] = $search_kondisi;
}

$sql .= " ORDER BY p.id_peminjaman DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$error = "";

if (isset($_POST["konfirmasi"])) {
    $status_alat  = $_POST["status_alat"]  ?? [];
    $catatan_alat = $_POST["catatan_alat"] ?? [];
    $semua_id_detail = $_POST["semua_id_detail"] ?? [];

    if (count($semua_id_detail) == 0) {
        $error = "Tidak ada item yang perlu dikonfirmasi.";
    } else {
        try {
            // PERBAIKAN N+1: ambil id_peminjaman SEBELUM loop (1 query, bukan query di dalam loop)
            $firstDetail = (int)$semua_id_detail[0];
            $stmtP = $pdo->prepare("SELECT id_peminjaman FROM detail_peminjaman WHERE id_detail=? LIMIT 1");
            $stmtP->execute([$firstDetail]);
            $id_peminjaman_fix = (int)($stmtP->fetchColumn() ?? 0);

            foreach ($semua_id_detail as $id_detail) {
                $id_detail = (int)$id_detail;
                $status   = $status_alat[$id_detail]  ?? "NORMAL";
                $catatan  = $catatan_alat[$id_detail] ?? "";

                $call = $pdo->prepare("CALL sp_pengembalian_konfirmasi_detail(?, ?, ?, ?)");
                $call->execute([$id_detail, $status, $catatan, $_SESSION["id_user"]]);
            }

            if ($id_peminjaman_fix) {
                $finalize = $pdo->prepare("CALL sp_pengembalian_finalize(?, ?)");
                $finalize->execute([$id_peminjaman_fix, $_SESSION["id_user"]]);
            }

            header("Location: list.php?success=" . urlencode("Berhasil dikonfirmasi"));
            exit;

        } catch (PDOException $e) {
            $error = $e->getMessage();
        }
    }
}

$pageTitle = "Konfirmasi Pengembalian";
$pageSubtitle = "Konfirmasi alat yang dikembalikan warga";
include "../../config/layout_petugas_top.php";
?>

<?php if (!empty($error)): ?>
  <div class="alert alert-danger">
    <span class="alert-icon"><i class="bi bi-exclamation-triangle-fill"></i></span>
    <span><?= htmlspecialchars($error) ?></span>
  </div>
<?php endif; ?>

<div class="filter-bar" style="margin-bottom:18px;">
  <form method="GET">
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
      <input type="text" name="search_id" class="form-control" placeholder="Cari ID Peminjaman / Detail" value="<?= htmlspecialchars($search_id) ?>" style="flex:1;min-width:180px;">
      <select name="search_kondisi" class="form-select" style="max-width:200px;">
        <option value="">Semua Kondisi</option>
        <option value="NORMAL" <?= $search_kondisi=="NORMAL"?"selected":"" ?>>NORMAL</option>
        <option value="RUSAK"  <?= $search_kondisi=="RUSAK" ?"selected":"" ?>>RUSAK</option>
        <option value="HILANG" <?= $search_kondisi=="HILANG"?"selected":"" ?>>HILANG</option>
      </select>
      <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Cari</button>
      <a href="pengembalian_alat.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
    </div>
  </form>
</div>

<form method="POST">
<?php foreach($data as $d): ?>
  <input type="hidden" name="semua_id_detail[]" value="<?= $d['id_detail'] ?>">
<?php endforeach; ?>

<div class="card">
  <div class="card-body-custom" style="padding:0;">
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID Pinjam</th>
            <th>User</th>
            <th>ID Detail</th>
            <th>Nama Alat</th>
            <th>Kondisi</th>
            <th>Catatan</th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($data)): ?>
            <tr><td colspan="6">
              <div class="empty-state">
                <span class="empty-state-icon"><i class="bi bi-box-arrow-left"></i></span>
                <span class="empty-state-text">Tidak ada item yang menunggu konfirmasi pengembalian</span>
              </div>
            </td></tr>
          <?php endif; ?>
          <?php foreach($data as $d): ?>
          <tr>
            <td><code style="background:var(--gray-100);padding:2px 8px;border-radius:4px;font-size:12px;">#<?= $d["id_peminjaman"] ?></code></td>
            <td style="font-weight:600;"><?= htmlspecialchars($d["username"] ?? '') ?></td>
            <td style="font-size:12px;color:var(--gray-500);"><?= $d["id_detail"] ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($d["nama_alat"] ?? '') ?></td>
            <td>
              <select name="status_alat[<?= $d["id_detail"] ?>]" class="form-select" style="min-width:130px;">
                <option value="NORMAL" <?= ($d["status_alat"] ?? "") == "NORMAL" ? "selected" : "" ?>>NORMAL</option>
                <option value="RUSAK"  <?= ($d["status_alat"] ?? "") == "RUSAK"  ? "selected" : "" ?>>RUSAK</option>
                <option value="HILANG" <?= ($d["status_alat"] ?? "") == "HILANG" ? "selected" : "" ?>>HILANG</option>
              </select>
            </td>
            <td>
              <input type="text" name="catatan_alat[<?= $d["id_detail"] ?>]" class="form-control"
                     value="<?= htmlspecialchars($d["catatan_alat"] ?? '') ?>"
                     placeholder="Opsional" style="min-width:180px;">
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if(!empty($data)): ?>
<div style="margin-top:16px;text-align:right;">
  <button type="submit" name="konfirmasi" class="btn btn-success btn-lg"
          onclick="return confirm('Konfirmasi pengembalian SEMUA <?= count($data) ?> item yang ditampilkan?')">
    <i class="bi bi-check-circle-fill"></i> Konfirmasi Semua Pengembalian (<?= count($data) ?> item)
  </button>
</div>
<?php endif; ?>
</form>

<?php include "../../config/layout_bottom.php"; ?>