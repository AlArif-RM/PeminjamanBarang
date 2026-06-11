<?php
require_once "../../config/auth_check.php";
requireRole("ADMIN");

$search = trim($_GET['search'] ?? '');
$allowedLimits = [10, 20, 50];
$limit = (int)($_GET['limit'] ?? 10);
if (!in_array($limit, $allowedLimits)) $limit = 10;
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// Count total
$sqlCount = "SELECT COUNT(*) FROM warga w";
$params = [];
if ($search !== '') {
    $sqlCount .= " WHERE w.nama LIKE ? OR w.nik LIKE ?";
    $params[] = "%$search%"; $params[] = "%$search%";
}
$stmtC = $pdo->prepare($sqlCount);
$stmtC->execute($params);
$totalData  = (int)$stmtC->fetchColumn();
$totalPages = max(1, (int)ceil($totalData / $limit));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page-1)*$limit; }

$sql = "SELECT w.*, u.username, u.status AS status_akun, u.role FROM warga w LEFT JOIN users u ON w.id_warga = u.id_warga";
if ($search !== '') $sql .= " WHERE w.nama LIKE ? OR w.nik LIKE ?";
$sql .= " ORDER BY w.id_warga DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Semua untuk print
$sqlAll = "SELECT w.*, u.username, u.status AS status_akun FROM warga w LEFT JOIN users u ON w.id_warga = u.id_warga";
if ($search !== '') $sqlAll .= " WHERE w.nama LIKE ? OR w.nik LIKE ?";
$sqlAll .= " ORDER BY w.id_warga DESC";
$stmtAll = $pdo->prepare($sqlAll);
$stmtAll->execute($params);
$dataAll = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

$pageTitle    = "Data Warga";
$pageSubtitle = "Manajemen data warga desa";
$topbarActions = '
  <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Print</button>
  <a href="tambah.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Tambah Warga</a>
';
include "../../config/layout_admin_top.php";
?>

<style>
#printArea { display:none; }
@media print {
  body * { visibility: hidden; }
  #printArea, #printArea * { visibility: visible; }
  #printArea { display:block !important; position:fixed; top:0; left:0; width:100%; }
  .print-table { width:100%; border-collapse:collapse; font-size:11px; }
  .print-table th, .print-table td { border:1px solid #ccc; padding:5px 8px; text-align:left; }
  .print-table th { background:#e5e7eb; font-weight:700; }
  .print-header h2 { font-size:16px; margin:0 0 4px; }
  .print-header p { font-size:11px; color:#666; margin:2px 0; }
}
.pag-bar { display:flex; justify-content:space-between; align-items:center; padding:14px 0; flex-wrap:wrap; gap:10px; margin-top:12px; }
.pag-info { font-size:13px; color:var(--gray-500); }
.pag-btns { display:flex; gap:8px; align-items:center; }
.btn-pag { padding:7px 14px; border:1px solid #e2e8f0; border-radius:var(--radius-md); font-size:13px; font-weight:600; color:#374151; background:#fff; text-decoration:none; display:inline-flex; align-items:center; gap:5px; transition:all 0.2s; }
.btn-pag:hover:not(.disabled) { border-color:var(--primary); color:var(--primary); }
.btn-pag.disabled { opacity:0.4; cursor:not-allowed; pointer-events:none; }
</style>

<!-- PRINT AREA -->
<div id="printArea">
  <div class="print-header">
    <h2>Data Warga Desa</h2>
    <p>SiPinjam Desa &mdash; Dicetak: <?= date('d/m/Y H:i') ?></p>
    <?php if ($search): ?><p>Filter: "<?= htmlspecialchars($search) ?>"</p><?php endif; ?>
    <p>Total: <?= $totalData ?> warga</p>
  </div>
  <br>
  <table class="print-table">
    <thead><tr><th>#</th><th>NIK</th><th>Nama</th><th>No HP</th><th>Alamat</th><th>Akun</th><th>Status</th></tr></thead>
    <tbody>
      <?php $no=1; foreach ($dataAll as $r): ?>
      <tr>
        <td><?= $no++ ?></td>
        <td><?= htmlspecialchars($r['nik']) ?></td>
        <td><?= htmlspecialchars($r['nama']) ?></td>
        <td><?= htmlspecialchars($r['no_hp'] ?? '-') ?></td>
        <td><?= htmlspecialchars($r['alamat'] ?? '-') ?></td>
        <td><?= htmlspecialchars($r['username'] ?? '-') ?></td>
        <td><?= htmlspecialchars($r['status_akun'] ?? 'Belum Ada Akun') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php if (isset($_SESSION['flash'])): ?>
  <div class="alert alert-info" data-auto-close>
    <span class="alert-icon"><i class="bi bi-info-circle-fill"></i></span>
    <span><?= $_SESSION['flash']; ?></span>
  </div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<!-- Filter Bar -->
<div class="card" style="margin-bottom:14px;">
  <div class="card-body-custom" style="padding:16px 20px;">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
      <div style="flex:1;min-width:200px;">
        <label style="font-size:12px;font-weight:600;color:var(--gray-500);margin-bottom:5px;display:block;">
          <i class="bi bi-search"></i> Cari Warga
        </label>
        <input type="text" name="search" class="form-control"
               placeholder="Cari berdasarkan nama atau NIK..."
               value="<?= htmlspecialchars($search) ?>" style="max-width:360px;">
      </div>
      <div style="display:flex;gap:8px;align-items:flex-end;">
        <select name="limit" class="form-select" style="width:auto;">
          <?php foreach ($allowedLimits as $l): ?>
            <option value="<?= $l ?>" <?= $limit==$l?'selected':'' ?>><?= $l ?>/hal</option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Cari</button>
        <?php if ($search !== ''): ?>
          <a href="list.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-clockwise"></i> Reset</a>
        <?php endif; ?>
      </div>
      <?php if ($search !== ''): ?>
        <div style="align-self:center;font-size:13px;color:var(--gray-500);margin-left:auto;">
          Ditemukan: <strong><?= $totalData ?></strong> warga untuk <em>"<?= htmlspecialchars($search) ?>"</em>
        </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Tabel -->
<div class="card">
  <div class="card-body-custom">
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th><th>NIK</th><th>Nama</th><th>No HP</th><th>Alamat</th><th>Status Akun</th><th style="text-align:center;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($data)): ?>
            <tr><td colspan="7"><div class="empty-state">
              <span class="empty-state-icon"><i class="bi bi-people"></i></span>
              <span class="empty-state-text">
                <?= $search ? 'Tidak ada warga yang cocok dengan "'.htmlspecialchars($search).'"' : 'Belum ada data warga' ?>
              </span>
            </div></td></tr>
          <?php endif; ?>
          <?php $no = $offset + 1; foreach ($data as $row): ?>
            <tr>
              <td style="color:var(--gray-500);font-size:12px;"><?= $no++ ?></td>
              <td><code style="background:var(--gray-100);padding:2px 6px;border-radius:4px;font-size:12px;"><?= htmlspecialchars($row['nik']) ?></code></td>
              <td style="font-weight:600;"><?= htmlspecialchars($row['nama']) ?></td>
              <td><?= $row['no_hp'] ? htmlspecialchars($row['no_hp']) : '<span style="color:var(--gray-300);">-</span>' ?></td>
              <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($row['alamat'] ?? '') ?>">
                <?= $row['alamat'] ? htmlspecialchars($row['alamat']) : '<span style="color:var(--gray-300);">-</span>' ?>
              </td>
              <td>
                <?php if ($row['username']): ?>
                  <span class="badge <?= $row['status_akun']=='AKTIF' ? 'badge-success' : 'badge-gray' ?>">
                    <i class="bi bi-<?= $row['status_akun']=='AKTIF' ? 'check-circle' : 'x-circle' ?>"></i>
                    <?= $row['status_akun'] ?> &nbsp;(<?= htmlspecialchars($row['username']) ?>)
                  </span>
                <?php else: ?>
                  <span class="badge badge-danger"><i class="bi bi-person-x"></i> Belum Ada Akun</span>
                <?php endif; ?>
              </td>
              <td style="text-align:center;">
                <div style="display:inline-flex;gap:6px;">
                  <a href="edit.php?id=<?= $row['id_warga'] ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil-square"></i></a>
                  <a href="hapus.php?id=<?= $row['id_warga'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Yakin hapus warga ini?')"><i class="bi bi-trash"></i></a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Pagination -->
<div class="pag-bar">
  <div class="pag-info">
    Menampilkan <strong><?= $totalData > 0 ? ($offset+1) : 0 ?>–<?= min($offset+$limit, $totalData) ?></strong>
    dari <strong><?= $totalData ?></strong> warga
  </div>
  <?php if ($totalPages > 1):
    $qP = $_GET; $qP['page'] = max(1, $page-1);
    $urlP = '?' . http_build_query(array_filter($qP, fn($v) => $v !== "" && $v !== null));
    $qN = $_GET; $qN['page'] = min($totalPages, $page+1);
    $urlN = '?' . http_build_query(array_filter($qN, fn($v) => $v !== "" && $v !== null));
  ?>
  <div class="pag-btns">
    <a href="<?= $urlP ?>" class="btn-pag <?= $page<=1?'disabled':'' ?>"><i class="bi bi-arrow-left"></i> Sebelumnya</a>
    <span style="font-size:13px;color:var(--gray-500);padding:0 6px;"><?= $page ?> / <?= $totalPages ?></span>
    <a href="<?= $urlN ?>" class="btn-pag <?= $page>=$totalPages?'disabled':'' ?>">Selanjutnya <i class="bi bi-arrow-right"></i></a>
  </div>
  <?php endif; ?>
</div>

<?php include "../../config/layout_bottom.php"; ?>
