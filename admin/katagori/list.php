<?php
require_once "../../config/auth_check.php";
requireRole("ADMIN");

$search = $_GET["search"] ?? "";
$limit = (int)($_GET["limit"] ?? 10);
$page = max(1, (int)($_GET["page"] ?? 1));
if ($limit != 10 && $limit != 20) $limit = 10;
$offset = ($page - 1) * $limit;

// Count
$sqlCount = "SELECT COUNT(*) AS total FROM katagori WHERE 1";
$paramsCount = [];
if ($search) { $sqlCount .= " AND nm_katagori LIKE ?"; $paramsCount[] = "%$search%"; }
$stmtC = $pdo->prepare($sqlCount); $stmtC->execute($paramsCount);
$totalData = $stmtC->fetch(PDO::FETCH_ASSOC)["total"];
$totalPages = ceil($totalData / $limit);

// Data with alat count
$sql = "SELECT k.id_katagori, k.nm_katagori, COUNT(DISTINCT b.nama_alat) AS jenis_alat, COUNT(b.id_alat) AS total_unit
        FROM katagori k
        LEFT JOIN alat b ON b.id_katagori = k.id_katagori
        WHERE 1";
$params = [];
if ($search) { $sql .= " AND k.nm_katagori LIKE ?"; $params[] = "%$search%"; }
$sql .= " GROUP BY k.id_katagori, k.nm_katagori ORDER BY k.nm_katagori ASC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$dataKatagori = $stmt->fetchAll(PDO::FETCH_ASSOC);

$flash = $_SESSION["flash"] ?? ""; unset($_SESSION["flash"]);
$flashError = $_SESSION["flash_error"] ?? ""; unset($_SESSION["flash_error"]);

$pageTitle = "Manajemen Kategori";
$pageSubtitle = "Kelola data kategori alat inventaris";
$topbarActions = '<a href="tambah.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Tambah Kategori</a>';
include "../../config/layout_admin_top.php";
?>

<?php if ($flash): ?>
  <div class="alert alert-success">
    <span class="alert-icon"><i class="bi bi-check-circle-fill"></i></span>
    <span><?= htmlspecialchars($flash) ?></span>
  </div>
<?php endif; ?>
<?php if ($flashError): ?>
  <div class="alert alert-danger">
    <span class="alert-icon"><i class="bi bi-exclamation-triangle-fill"></i></span>
    <span><?= $flashError ?></span>
  </div>
<?php endif; ?>

<div class="filter-bar">
  <form method="GET">
    <div class="filter-bar-grid">
      <div class="input-group">
        <span class="input-group-text"><i class="bi bi-search"></i></span>
        <input type="text" name="search" class="form-control" placeholder="Cari nama kategori..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <select name="limit" class="form-select">
        <option value="10" <?= $limit == 10 ? 'selected' : '' ?>>10 per halaman</option>
        <option value="20" <?= $limit == 20 ? 'selected' : '' ?>>20 per halaman</option>
      </select>
      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button>
        <a href="list.php" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
      </div>
    </div>
  </form>
</div>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
  <p style="font-size:13px;color:var(--gray-500);margin:0;">
    Menampilkan <strong><?= count($dataKatagori) ?></strong> dari <strong><?= $totalData ?></strong> kategori
  </p>
</div>

<div class="card">
  <div class="card-body-custom" style="padding:0;">
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th style="width:50px;">#</th>
            <th>Nama Kategori</th>
            <th style="text-align:center;">Jenis Alat</th>
            <th style="text-align:center;">Total Unit</th>
            <th style="text-align:center;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($dataKatagori)): ?>
            <tr><td colspan="5"><div class="empty-state"><span class="empty-state-icon"><i class="bi bi-tags"></i></span><span class="empty-state-text">Data kategori tidak ditemukan</span></div></td></tr>
          <?php endif; ?>
          <?php foreach ($dataKatagori as $i => $k): ?>
            <tr>
              <td><?= $offset + $i + 1 ?></td>
              <td><strong><?= htmlspecialchars($k['nm_katagori']) ?></strong></td>
              <td style="text-align:center;"><span class="badge badge-primary"><?= $k['jenis_alat'] ?> jenis</span></td>
              <td style="text-align:center;"><span class="badge badge-gray"><?= $k['total_unit'] ?> unit</span></td>
              <td style="text-align:center;">
                <a href="edit.php?id=<?= $k['id_katagori'] ?>" class="btn btn-warning btn-sm" title="Edit"><i class="bi bi-pencil-fill"></i></a>
                <a href="hapus.php?id=<?= $k['id_katagori'] ?>" class="btn btn-danger btn-sm" title="Hapus"
                   onclick="return confirm('Hapus kategori ini? Pastikan tidak ada alat yang menggunakan kategori ini.')" ><i class="bi bi-trash-fill"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination-wrapper">
  <div class="pagination">
    <?php if ($page > 1): ?>
      <a href="?search=<?= urlencode($search) ?>&limit=<?= $limit ?>&page=<?= $page - 1 ?>" class="page-btn"><i class="bi bi-chevron-left"></i></a>
    <?php endif; ?>
    <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
      <a href="?search=<?= urlencode($search) ?>&limit=<?= $limit ?>&page=<?= $p ?>" class="page-btn <?= $p == $page ? 'active' : '' ?>"><?= $p ?></a>
    <?php endfor; ?>
    <?php if ($page < $totalPages): ?>
      <a href="?search=<?= urlencode($search) ?>&limit=<?= $limit ?>&page=<?= $page + 1 ?>" class="page-btn"><i class="bi bi-chevron-right"></i></a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php include "../../config/layout_bottom.php"; ?>
