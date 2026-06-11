<?php
require_once "../config/auth_check.php";
requireRole("ADMIN");

$search = $_GET["search"] ?? "";
$allowedLimits = [10, 20, 50, 100];
$limit = (int)($_GET["limit"] ?? 10);
if (!in_array($limit, $allowedLimits, true)) $limit = 10;
$page   = max(1, (int)($_GET["page"] ?? 1));
$offset = ($page - 1) * $limit;

$sqlBase = "SELECT ld.*, u.username AS user_name, p.username AS petugas_name
    FROM log_denda ld
    JOIN users u ON ld.id_user = u.id_user
    LEFT JOIN users p ON ld.id_petugas = p.id_user";
$params = [];

if (!empty($search)) {
    $sqlBase .= " WHERE u.username LIKE ? OR (p.username LIKE ?) OR ld.aksi LIKE ? OR ld.id_denda LIKE ?";
    $params[] = "%$search%"; $params[] = "%$search%";
    $params[] = "%$search%"; $params[] = "%$search%";
}
$sqlBase .= " ORDER BY ld.waktu DESC";

$sqlCount = preg_replace("/ORDER BY\s+.*$/i", "", $sqlBase);
$stmtC = $pdo->prepare("SELECT COUNT(*) FROM ($sqlCount) t");
$stmtC->execute($params);
$totalData  = (int)$stmtC->fetchColumn();
$totalPages = max(1, (int)ceil($totalData / $limit));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $limit; }

$sql = $sqlBase . " LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Untuk print: ambil semua
$stmtAll = $pdo->prepare($sqlBase);
$stmtAll->execute($params);
$dataAll = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
$totalJumlah = array_sum(array_column($dataAll, 'jumlah'));

$pageTitle    = "Log Denda";
$pageSubtitle = "Riwayat seluruh aktivitas denda";
$topbarActions = '<button onclick="printLog()" class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Print</button>';
$extraHead = <<<HTML
<style>
.log-header {
  background: linear-gradient(135deg, #dc2626 0%, #b91c1c 60%, #7f1d1d 100%);
  border-radius: var(--radius-xl) var(--radius-xl) 0 0;
  padding: 28px 32px 36px; position: relative; overflow: hidden;
}
.log-header::before { content:''; position:absolute; top:-30px; right:-30px; width:160px; height:160px; border-radius:50%; background:rgba(255,255,255,0.06); }
.log-header::after  { content:''; position:absolute; bottom:-20px; left:20px; width:90px; height:90px; border-radius:50%; background:rgba(255,255,255,0.04); }
.log-header-badge { display:inline-flex; align-items:center; gap:6px; background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); border-radius:var(--radius-full); padding:4px 12px; font-size:11px; font-weight:600; color:rgba(255,255,255,0.85); margin-bottom:12px; letter-spacing:0.5px; position:relative; z-index:1; }
.log-header-title { font-size:22px; font-weight:700; color:#fff; margin:0 0 4px; position:relative; z-index:1; }
.log-header-sub   { font-size:13px; color:rgba(255,255,255,0.7); margin:0; position:relative; z-index:1; }
.log-stats { display:flex; gap:16px; margin-top:16px; position:relative; z-index:1; flex-wrap:wrap; }
.log-stat-item { background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.15); border-radius:var(--radius-md); padding:10px 16px; }
.log-stat-num  { font-size:20px; font-weight:800; color:#fff; font-family:'JetBrains Mono',monospace; line-height:1; }
.log-stat-lbl  { font-size:11px; color:rgba(255,255,255,0.65); margin-top:2px; }

.log-search-wrap { background:#fff; padding:20px 24px; border-bottom:1px solid #f1f5f9; }
.search-row { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.search-input-wrap { position:relative; flex:1; min-width:180px; }
.search-icon { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#9ca3af; font-size:15px; pointer-events:none; }
.search-input { width:100%; padding:11px 16px 11px 42px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:14px; font-family:inherit; outline:none; transition:all 0.2s; box-sizing:border-box; background:#fafafa; color:#111827; }
.search-input:focus { border-color:#dc2626; background:#fff; box-shadow:0 0 0 4px rgba(220,38,38,0.08); }
.search-input::placeholder { color:#9ca3af; }
.limit-select { padding:11px 14px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:13px; font-family:inherit; background:#fafafa; color:#374151; outline:none; cursor:pointer; }
.btn-search { padding:11px 20px; background:linear-gradient(135deg,#dc2626,#b91c1c); color:#fff; border:none; border-radius:var(--radius-md); font-size:13px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px; white-space:nowrap; transition:all 0.2s; }
.btn-search:hover { transform:translateY(-1px); box-shadow:0 4px 12px rgba(220,38,38,0.3); }
.btn-reset { padding:11px 16px; background:#f3f4f6; color:#6b7280; border:none; border-radius:var(--radius-md); font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; display:flex; align-items:center; gap:6px; white-space:nowrap; transition:all 0.2s; }
.btn-reset:hover { background:#e5e7eb; color:#374151; }

.log-table-wrap { background:#fff; border-radius:0 0 var(--radius-xl) var(--radius-xl); overflow:hidden; box-shadow:var(--shadow-xl); }
.tbl-log { width:100%; border-collapse:collapse; }
.tbl-log thead th { background:#f8fafc; color:#64748b; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; padding:13px 16px; border-bottom:2px solid #e2e8f0; white-space:nowrap; }
.tbl-log tbody td { padding:14px 16px; border-bottom:1px solid #f1f5f9; font-size:13.5px; color:#1e293b; }
.tbl-log tbody tr:hover { background:#fef2f2; }
.tbl-log tbody tr:last-child td { border-bottom:none; }

.aksi-badge { display:inline-flex; align-items:center; gap:5px; padding:4px 11px; border-radius:var(--radius-full); font-size:11px; font-weight:700; letter-spacing:0.3px; }
.aksi-DENDA_DIBUAT   { background:#fee2e2; color:#991b1b; }
.aksi-DENDA_LUNAS    { background:#dcfce7; color:#166534; }
.aksi-DENDA_DIBAYAR  { background:#dbeafe; color:#1e40af; }
.aksi-DENDA_DIUBAH   { background:#fef3c7; color:#92400e; }
.aksi-DENDA_DIBATALKAN { background:#f3f4f6; color:#6b7280; }
.aksi-default { background:#e5e7eb; color:#374151; }

.jumlah-denda { font-family:'JetBrains Mono',monospace; font-weight:700; color:#dc2626; }
.time-cell { font-family:'JetBrains Mono',monospace; font-size:12px; color:#6b7280; }
.id-cell   { font-family:'JetBrains Mono',monospace; font-size:12px; font-weight:700; color:#374151; }
.user-chip-sm { display:inline-flex; align-items:center; gap:6px; }
.user-avatar-sm { width:24px; height:24px; border-radius:50%; background:#fee2e2; color:#dc2626; display:flex; align-items:center; justify-content:center; font-size:10px; font-weight:800; flex-shrink:0; }
.petugas-avatar-sm { background:#fef3c7; color:#d97706; }

.pagination-bar { display:flex; justify-content:space-between; align-items:center; padding:16px 24px; background:#f8fafc; border-top:1px solid #e2e8f0; flex-wrap:wrap; gap:10px; }
.pagination-info { font-size:13px; color:#6b7280; }
.pagination-btns { display:flex; gap:8px; align-items:center; }
.btn-page { padding:8px 14px; border:1px solid #e2e8f0; border-radius:var(--radius-md); font-size:13px; font-weight:600; color:#374151; background:#fff; text-decoration:none; display:flex; align-items:center; gap:5px; transition:all 0.2s; }
.btn-page:hover:not(.disabled) { border-color:#dc2626; color:#dc2626; background:#fef2f2; }
.btn-page.disabled { opacity:0.4; cursor:not-allowed; pointer-events:none; }

.empty-state { padding:60px 20px; text-align:center; color:#9ca3af; }
.empty-state-icon { font-size:48px; margin-bottom:16px; opacity:0.4; }
.empty-state-title { font-size:16px; font-weight:600; color:#6b7280; margin-bottom:6px; }

#printArea { display:none; }
@media print {
  body * { visibility: hidden; }
  #printArea, #printArea * { visibility: visible; }
  #printArea { display:block !important; position:fixed; top:0; left:0; width:100%; }
  .print-table { width:100%; border-collapse:collapse; font-size:11px; }
  .print-table th, .print-table td { border:1px solid #ccc; padding:5px 8px; text-align:left; }
  .print-table th { background:#e5e7eb; font-weight:700; }
  .print-header { margin-bottom:12px; }
  .print-header h2 { font-size:16px; margin:0 0 4px; }
  .print-header p { font-size:11px; color:#666; margin:0; }
}
</style>
HTML;
include "../config/layout_admin_top.php";
?>

<?php if (isset($_SESSION['flash'])): ?>
  <div class="alert alert-info" data-auto-close>
    <span class="alert-icon"><i class="bi bi-info-circle-fill"></i></span>
    <span><?= $_SESSION['flash'] ?></span>
  </div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div id="printArea">
  <div class="print-header">
    <h2>Log Aktivitas Denda</h2>
    <p>SiPinjam Desa &mdash; Dicetak: <?= date('d/m/Y H:i') ?><?= $search ? ' | Filter: "'.htmlspecialchars($search).'"' : '' ?></p>
    <p>Total: <?= $totalData ?> record | Total nominal: Rp <?= number_format($totalJumlah, 0, ',', '.') ?></p>
  </div>
  <table class="print-table">
    <thead><tr><th>Waktu</th><th>ID Denda</th><th>User</th><th>Petugas</th><th>Aksi</th><th>Jumlah</th><th>Keterangan</th></tr></thead>
    <tbody>
      <?php foreach ($dataAll as $r): ?>
      <tr>
        <td><?= htmlspecialchars($r['waktu']) ?></td>
        <td>#<?= (int)$r['id_denda'] ?></td>
        <td><?= htmlspecialchars($r['user_name']) ?></td>
        <td><?= htmlspecialchars($r['petugas_name'] ?? '-') ?></td>
        <td><?= htmlspecialchars($r['aksi']) ?></td>
        <td><?= $r['jumlah'] > 0 ? 'Rp '.number_format($r['jumlah'],0,',','.') : '-' ?></td>
        <td><?= htmlspecialchars($r['keterangan'] ?? '-') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="log-container">
  <div class="log-header">
    <div class="log-header-badge"><i class="bi bi-exclamation-triangle-fill"></i> RIWAYAT DENDA</div>
    <h2 class="log-header-title">Log Aktivitas Denda</h2>
    <p class="log-header-sub">Rekam jejak seluruh aktivitas pencatatan dan pembayaran denda</p>
    <div class="log-stats">
      <div class="log-stat-item">
        <div class="log-stat-num"><?= $totalData ?></div>
        <div class="log-stat-lbl">Total record</div>
      </div>
      <div class="log-stat-item">
        <div class="log-stat-num"><?= $page ?> / <?= $totalPages ?></div>
        <div class="log-stat-lbl">Halaman</div>
      </div>
      <div class="log-stat-item">
        <div class="log-stat-num">Rp <?= number_format($totalJumlah, 0, ',', '.') ?></div>
        <div class="log-stat-lbl">Total nominal denda</div>
      </div>
    </div>
  </div>

  <div class="log-search-wrap">
    <form method="get" style="margin:0;">
      <div class="search-row">
        <div class="search-input-wrap">
          <i class="bi bi-search search-icon"></i>
          <input type="text" name="search" class="search-input"
                 value="<?= htmlspecialchars($search) ?>"
                 placeholder="Cari user, petugas, aksi, atau ID denda...">
        </div>
        <select name="limit" class="limit-select">
          <?php foreach ($allowedLimits as $l): ?>
            <option value="<?= $l ?>" <?= $limit == $l ? 'selected' : '' ?>><?= $l ?>/hal</option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-search"><i class="bi bi-search"></i> Cari</button>
        <a href="log_denda.php" class="btn-reset"><i class="bi bi-arrow-repeat"></i> Reset</a>
      </div>
    </form>
  </div>

  <div class="log-table-wrap">
    <div style="overflow-x:auto;">
      <table class="tbl-log">
        <thead>
          <tr><th>Waktu</th><th>ID Denda</th><th>User</th><th>Petugas</th><th>Aksi</th><th>Jumlah</th><th>Keterangan</th></tr>
        </thead>
        <tbody>
          <?php if (empty($data)): ?>
            <tr><td colspan="7">
              <div class="empty-state">
                <div class="empty-state-icon"><i class="bi bi-receipt"></i></div>
                <div class="empty-state-title">Belum ada data log denda</div>
                <div style="font-size:13px;"><?= !empty($search) ? 'Tidak ada hasil untuk "'.htmlspecialchars($search).'"' : 'Log aktivitas denda akan muncul di sini' ?></div>
              </div>
            </td></tr>
          <?php else: ?>
            <?php foreach ($data as $row): ?>
              <?php
              $aksiClass = match(strtoupper($row['aksi'])) {
                'DENDA_DIBUAT'     => 'aksi-DENDA_DIBUAT',
                'DENDA_LUNAS'     => 'aksi-DENDA_LUNAS',
                'DENDA_DIBAYAR'   => 'aksi-DENDA_DIBAYAR',
                'DENDA_DIUBAH'    => 'aksi-DENDA_DIUBAH',
                'DENDA_DIBATALKAN'=> 'aksi-DENDA_DIBATALKAN',
                default           => 'aksi-default',
              };
              ?>
              <tr>
                <td class="time-cell"><?= htmlspecialchars($row['waktu']) ?></td>
                <td class="id-cell">#<?= (int)$row['id_denda'] ?></td>
                <td>
                  <div class="user-chip-sm">
                    <div class="user-avatar-sm"><?= strtoupper(substr($row['user_name'], 0, 1)) ?></div>
                    <span><?= htmlspecialchars($row['user_name']) ?></span>
                  </div>
                </td>
                <td>
                  <?php if ($row['petugas_name']): ?>
                  <div class="user-chip-sm">
                    <div class="user-avatar-sm petugas-avatar-sm"><?= strtoupper(substr($row['petugas_name'], 0, 1)) ?></div>
                    <span><?= htmlspecialchars($row['petugas_name']) ?></span>
                  </div>
                  <?php else: ?><span style="color:#9ca3af;font-size:12px;">— Sistem</span><?php endif; ?>
                </td>
                <td><span class="aksi-badge <?= $aksiClass ?>"><?= htmlspecialchars($row['aksi']) ?></span></td>
                <td class="jumlah-denda"><?= $row['jumlah'] > 0 ? 'Rp '.number_format($row['jumlah'],0,',','.') : '—' ?></td>
                <td style="color:#6b7280;font-size:12.5px;"><?= htmlspecialchars($row['keterangan'] ?? '-') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="pagination-bar">
      <div class="pagination-info">
        Menampilkan <strong><?= $totalData > 0 ? ($offset+1) : 0 ?>–<?= min($offset+$limit, $totalData) ?></strong>
        dari <strong><?= $totalData ?></strong> record
      </div>
      <?php if ($totalPages > 1):
        $qPrev = $_GET; $qPrev['page'] = max(1, $page-1);
        $urlPrev = '?' . http_build_query(array_filter($qPrev, fn($v) => $v !== "" && $v !== null));
        $qNext = $_GET; $qNext['page'] = min($totalPages, $page+1);
        $urlNext = '?' . http_build_query(array_filter($qNext, fn($v) => $v !== "" && $v !== null));
      ?>
      <div class="pagination-btns">
        <a href="<?= $urlPrev ?>" class="btn-page <?= $page<=1?'disabled':'' ?>"><i class="bi bi-arrow-left"></i> Sebelumnya</a>
        <span style="font-size:13px;color:#6b7280;padding:0 6px;"><?= $page ?> / <?= $totalPages ?></span>
        <a href="<?= $urlNext ?>" class="btn-page <?= $page>=$totalPages?'disabled':'' ?>">Selanjutnya <i class="bi bi-arrow-right"></i></a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
function printLog() { window.print(); }
</script>

<?php include "../config/layout_bottom.php"; ?>
