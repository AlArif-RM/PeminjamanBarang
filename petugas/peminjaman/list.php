<?php
// petugas/peminjaman/list.php
// Daftar semua peminjaman aktif yang perlu diproses oleh petugas
// Termasuk peminjaman yang menunggu serah terima dan pengembalian alat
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
if ($status) { $where .= " AND p.status=?"; $params[] = $status; }

// Count
$sqlCount = "SELECT COUNT(*) FROM peminjaman p $where";
$stmtC = $pdo->prepare($sqlCount);
$stmtC->execute($params);
$totalData = (int)$stmtC->fetchColumn();
$totalPages = max(1, (int)ceil($totalData / $limit));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $limit; }

// Data
$sql = "
  SELECT p.*, u.username, w.nama
  FROM peminjaman p
  JOIN users u ON p.id_user = u.id_user
  LEFT JOIN warga w ON u.id_warga = w.id_warga
  $where
  ORDER BY p.id_peminjaman DESC
  LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle    = "Data Peminjaman";
$pageSubtitle = "Kelola peminjaman, serah terima, dan pengembalian";
include "../../config/layout_petugas_top.php";

// Helper for pagination links
function build_qs(array $overrides = []): string {
  $q = array_merge($_GET, $overrides);
  // keep it tidy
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
          <?php foreach(['PENDING','DISETUJUI','DIPINJAM','MENUNGGU_KONFIRMASI_KEMBALI','SELESAI','DITOLAK','BERMASALAH','DIBATALKAN'] as $s): ?>
            <option value="<?= $s ?>" <?= $status==$s?'selected':'' ?>><?= $s ?></option>
          <?php endforeach; ?>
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
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan</button>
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
          <tr><th>ID</th><th>Warga</th><th>Waktu Pinjam</th><th>Rencana Kembali</th><th>Tipe</th><th>Status</th><th style="text-align:center;">Aksi</th></tr>
        </thead>
        <tbody>
          <?php if(empty($result)): ?>
            <tr><td colspan="7"><div class="empty-state"><span class="empty-state-icon"><i class="bi bi-arrow-left-right"></i></span><span class="empty-state-text">Tidak ada data peminjaman</span></div></td></tr>
          <?php endif; ?>
          <?php foreach($result as $row): ?>
            <tr>
              <td><code style="background:var(--gray-100);padding:2px 8px;border-radius:4px;font-size:12px;">#<?= $row['id_peminjaman'] ?></code></td>
              <td>
                <div style="font-weight:600;font-size:13.5px;"><?= htmlspecialchars($row['nama'] ?? $row['username']) ?></div>
                <div style="font-size:12px;color:var(--gray-500);">@<?= htmlspecialchars($row['username']) ?></div>
              </td>
              <td><?= date('d M Y H:i', strtotime($row['waktu_pinjam'])) ?></td>
              <td><?= date('d M Y H:i', strtotime($row['waktu_kembali_rencana'])) ?></td>
              <td><span class="badge badge-gray"><?= $row['tipe_durasi'] ?></span></td>
              <td><span class="badge status-<?= $row['status'] ?>"><?= $row['status'] ?></span></td>
              <td style="text-align:center;">
                <div style="display:inline-flex;gap:6px;">
                  <a href="detail.php?id=<?= $row['id_peminjaman'] ?>" class="btn btn-info btn-sm"><i class="bi bi-eye"></i></a>
                  <?php if($row['status']=='PENDING'): ?>
                    <a href="setujui.php?id=<?= $row['id_peminjaman'] ?>" class="btn btn-success btn-sm" onclick="return confirm('Setujui peminjaman ini?')"><i class="bi bi-check"></i></a>
                    <a href="peminjaman_tolak.php?id=<?= $row['id_peminjaman'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Tolak peminjaman ini?')"><i class="bi bi-x"></i></a>
                  <?php elseif($row['status']=='DISETUJUI'): ?>
                    <a href="serah_alat.php?id=<?= $row['id_peminjaman'] ?>" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-right"></i> Serahkan</a>
                  <?php elseif($row['status']=='MENUNGGU_KONFIRMASI_KEMBALI'): ?>
                    <a href="pengembalian_alat.php?id=<?= $row['id_peminjaman'] ?>" class="btn btn-warning btn-sm"><i class="bi bi-box-arrow-left"></i> Terima</a>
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
    <a class="btn btn-outline-secondary btn-sm <?= $page<=1?'disabled':'' ?>" href="?<?= build_qs(['page'=>max(1,$page-1)]) ?>">
      <i class="bi bi-arrow-left"></i> Sebelumnya
    </a>

    <div style="font-size:13px;color:var(--gray-500);">
      Halaman <?= $page ?> dari <?= $totalPages ?>
    </div>

    <a class="btn btn-outline-secondary btn-sm <?= $page>=$totalPages?'disabled':'' ?>" href="?<?= build_qs(['page'=>min($totalPages,$page+1)]) ?>">
      Selanjutnya <i class="bi bi-arrow-right"></i>
    </a>
  </div>
<?php endif; ?>

<?php include "../../config/layout_bottom.php"; ?>
