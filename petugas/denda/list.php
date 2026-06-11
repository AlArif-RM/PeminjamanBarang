<?php
// petugas/denda/list.php
// Daftar semua denda aktif yang perlu diproses pembayarannya
// Petugas memverifikasi bukti bayar dari warga di halaman ini
require_once "../../config/auth_check.php";
requireRole("PETUGAS");

$status = $_GET["status"] ?? "";

// Pagination + limit
$allowedLimits = [10, 20, 50, 100];
$limit = (int)($_GET['limit'] ?? 10);
if (!in_array($limit, $allowedLimits, true)) $limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

$where  = "WHERE 1";
$params = [];
if($status){ $where .= " AND d.status=?"; $params[] = $status; }

// Count
$sqlCount = "SELECT COUNT(*)
  FROM denda d
  JOIN detail_peminjaman dp ON d.id_detail = dp.id_detail
  JOIN peminjaman p ON dp.id_peminjaman = p.id_peminjaman
  $where";
$stmtC = $pdo->prepare($sqlCount);
$stmtC->execute($params);
$totalData = (int)$stmtC->fetchColumn();
$totalPages = max(1, (int)ceil($totalData / $limit));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $limit; }

$sql = "
  SELECT d.*, dp.id_peminjaman, p.id_user, u.username, w.nama
  FROM denda d
  JOIN detail_peminjaman dp ON d.id_detail = dp.id_detail
  JOIN peminjaman p ON dp.id_peminjaman = p.id_peminjaman
  JOIN users u ON p.id_user = u.id_user
  LEFT JOIN warga w ON u.id_warga = w.id_warga
  $where
  ORDER BY d.id_denda DESC
  LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle    = "Data Denda";
$pageSubtitle = "Kelola denda dan konfirmasi pembayaran";
include "../../config/layout_petugas_top.php";

function build_qs(array $overrides = []): string {
  $q = array_merge($_GET, $overrides);
  foreach ($q as $k => $v) {
    if ($v === "" || $v === null) unset($q[$k]);
  }
  return http_build_query($q);
}
?>

<div class="filter-bar">
  <form method="GET">
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
      <div>
        <label style="font-size:12px;font-weight:600;color:var(--gray-500);margin-bottom:5px;display:block;">Status</label>
        <select name="status" class="form-select" style="max-width:220px;">
          <option value="">-- Semua Status --</option>
          <option value="BELUM_LUNAS" <?= $status=='BELUM_LUNAS'?'selected':'' ?>>Belum Lunas</option>
          <option value="LUNAS"       <?= $status=='LUNAS'?'selected':'' ?>>Lunas</option>
        </select>
      </div>

      <div>
        <label style="font-size:12px;font-weight:600;color:var(--gray-500);margin-bottom:5px;display:block;">Tampilkan</label>
        <select name="limit" class="form-select" style="max-width:180px;">
          <?php foreach($allowedLimits as $l): ?>
            <option value="<?= $l ?>" <?= $limit==$l?'selected':'' ?>><?= $l ?> / halaman</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div style="display:flex;gap:8px;align-self:flex-end;">
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button>
        <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i> Reset</a>
      </div>
    </div>
  </form>
</div>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
  <div style="font-size:13px;color:var(--gray-500);">
    Menampilkan <strong><?= count($result) ?></strong> dari <strong><?= $totalData ?></strong> data
  </div>
  <div style="font-size:12.5px;color:var(--gray-500);">
    Halaman <strong><?= $page ?></strong> / <strong><?= $totalPages ?></strong>
  </div>
</div>

<div class="card">
  <div class="card-body-custom" style="padding:0;">
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr><th>ID Denda</th><th>Warga</th><th>ID Peminjaman</th><th>Jenis</th><th>Jumlah Denda</th><th>Tgl Denda</th><th>Status</th><th style="text-align:center;">Aksi</th></tr>
        </thead>
        <tbody>
          <?php if(empty($result)): ?>
            <tr><td colspan="8"><div class="empty-state"><span class="empty-state-icon"><i class="bi bi-receipt"></i></span><span class="empty-state-text">Tidak ada data denda</span></div></td></tr>
          <?php endif; ?>
          <?php foreach($result as $row): ?>
            <tr>
              <td><code style="background:var(--gray-100);padding:2px 8px;border-radius:4px;font-size:12px;">#<?= $row['id_denda'] ?></code></td>
              <td>
                <div style="font-weight:600;"><?= htmlspecialchars($row['nama'] ?? $row['username']) ?></div>
                <div style="font-size:12px;color:var(--gray-500);">@<?= htmlspecialchars($row['username']) ?></div>
              </td>
              <td><code style="background:var(--gray-100);padding:2px 8px;border-radius:4px;font-size:12px;">#<?= $row['id_peminjaman'] ?></code></td>
              <td><span class="badge badge-danger"><?= htmlspecialchars($row['jenis']) ?></span></td>
              <td style="font-family:'Fira Code',monospace;font-weight:700;color:var(--danger);">Rp <?= number_format($row['jumlah_denda'],0,',','.') ?></td>
              <td style="font-size:13px;"><?= $row['tanggal_denda'] ? date('d M Y', strtotime($row['tanggal_denda'])) : '-' ?></td>
              <td>
                <span class="badge <?= $row['status']=='LUNAS'?'badge-success':'badge-danger' ?>">
                  <?= str_replace('_', ' ', $row['status']) ?>
                </span>
              </td>
              <td style="text-align:center;">
                <div style="display:inline-flex;gap:6px;">
                  <a href="detail.php?id=<?= $row['id_denda'] ?>" class="btn btn-info btn-sm"><i class="bi bi-eye"></i></a>
                  <?php if($row['status']=='BELUM_LUNAS'): ?>
                    <a href="pembayaran.php?id=<?= $row['id_denda'] ?>" class="btn btn-success btn-sm"><i class="bi bi-check-circle"></i> Konfirmasi</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if($totalPages > 1): ?>
  <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px;gap:10px;flex-wrap:wrap;">
    <a class="btn btn-outline-secondary btn-sm <?= $page<=1?'disabled':'' ?>" href="?<?= build_qs(['page'=>max(1,$page-1)]) ?>"><i class="bi bi-arrow-left"></i> Sebelumnya</a>
    <div style="font-size:13px;color:var(--gray-500);">Halaman <?= $page ?> dari <?= $totalPages ?></div>
    <a class="btn btn-outline-secondary btn-sm <?= $page>=$totalPages?'disabled':'' ?>" href="?<?= build_qs(['page'=>min($totalPages,$page+1)]) ?>">Selanjutnya <i class="bi bi-arrow-right"></i></a>
  </div>
<?php endif; ?>

<?php include "../../config/layout_bottom.php"; ?>
