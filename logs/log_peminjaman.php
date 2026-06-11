<?php
// logs/log_peminjaman.php
// Halaman untuk melihat riwayat seluruh aktivitas peminjaman di sistem
// Dilengkapi pagination dan filter jumlah per halaman
// Hanya bisa diakses oleh role ADMIN

require_once "../config/auth_check.php";
requireRole("ADMIN"); // Pastikan yang mengakses adalah ADMIN

// ─── AMBIL PARAMETER PENCARIAN & PAGINATION ───────────────────────────────────
$search = $_GET["search"] ?? "";

// Batas jumlah data per halaman yang diperbolehkan
$allowedLimits = [10, 20, 50, 100];
$limit = (int)($_GET["limit"] ?? 10);
if (!in_array($limit, $allowedLimits, true)) $limit = 10;

// Hitung offset berdasarkan halaman aktif
$page   = max(1, (int)($_GET["page"] ?? 1));
$offset = ($page - 1) * $limit;

// ─── QUERY DATA LOG PEMINJAMAN ────────────────────────────────────────────────
// Join ke users untuk mendapatkan username yang melakukan aksi
$sql = "
    SELECT lp.*, u.username
    FROM log_peminjaman lp
    JOIN users u ON lp.dilakukan_oleh = u.id_user
";
$params = [];

// Tambahkan filter pencarian jika ada keyword
if (!empty($search)) {
    $sql .= " WHERE u.username LIKE ? OR lp.aksi LIKE ? OR lp.id_peminjaman LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY lp.waktu DESC";

// ─── HITUNG TOTAL DATA UNTUK PAGINATION ──────────────────────────────────────
// Hapus ORDER BY dari query utama untuk query COUNT
$sqlCountBase = preg_replace("/ORDER BY\s+.*$/i", "", $sql);
$stmtC = $pdo->prepare("SELECT COUNT(*) FROM (" . $sqlCountBase . ") t");
$stmtC->execute($params);
$totalData  = (int)$stmtC->fetchColumn();
$totalPages = max(1, (int)ceil($totalData / $limit));

// Koreksi halaman aktif jika melebihi total halaman
if ($page > $totalPages) {
    $page   = $totalPages;
    $offset = ($page - 1) * $limit;
}

// Tambahkan LIMIT dan OFFSET untuk pagination
$sql .= " LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── SETUP HALAMAN ────────────────────────────────────────────────────────────
// Untuk print: ambil semua data tanpa limit
$sqlAll = $sql;
// Hapus LIMIT OFFSET dari sqlAll
$sqlAll = preg_replace("/\\s*LIMIT\\s+\\d+\\s+OFFSET\\s+\\d+$/i", "", $sqlAll);
$stmtAll = $pdo->prepare($sqlAll);
$stmtAll->execute($params);
$dataAll = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

$pageTitle    = "Log Peminjaman";
$pageSubtitle = "Riwayat seluruh aktivitas peminjaman";
$topbarActions = '<button onclick="printLog()" class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Print</button>';
$extraHead    = <<<HTML
<style>
/* ─── Header Card ─────────────────────────────────────────────────────────── */
.log-header {
  background: linear-gradient(135deg, #059669 0%, #047857 60%, #064e3b 100%);
  border-radius: var(--radius-xl) var(--radius-xl) 0 0;
  padding: 28px 32px 36px;
  position: relative; overflow: hidden;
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

/* ─── Search & Filter Bar ─────────────────────────────────────────────────── */
.log-search-wrap { background:#fff; padding:20px 24px; border-bottom:1px solid #f1f5f9; }
.search-row { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.search-input-wrap { position:relative; flex:1; min-width:200px; }
.search-icon { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#9ca3af; font-size:15px; pointer-events:none; }
.search-input { width:100%; padding:11px 16px 11px 42px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:14px; font-family:inherit; outline:none; transition:all 0.2s; box-sizing:border-box; background:#fafafa; color:#111827; }
.search-input:focus { border-color:#059669; background:#fff; box-shadow:0 0 0 4px rgba(5,150,105,0.08); }
.search-input::placeholder { color:#9ca3af; }
.limit-select { padding:11px 14px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:13px; font-family:inherit; background:#fafafa; color:#374151; outline:none; cursor:pointer; transition:border-color 0.2s; }
.limit-select:focus { border-color:#059669; }
.btn-search { padding:11px 20px; background:linear-gradient(135deg,#059669,#047857); color:#fff; border:none; border-radius:var(--radius-md); font-size:13px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px; white-space:nowrap; transition:all 0.2s; }
.btn-search:hover { transform:translateY(-1px); box-shadow:0 4px 12px rgba(5,150,105,0.3); }
.btn-reset { padding:11px 16px; background:#f3f4f6; color:#6b7280; border:none; border-radius:var(--radius-md); font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; display:flex; align-items:center; gap:6px; white-space:nowrap; transition:all 0.2s; }
.btn-reset:hover { background:#e5e7eb; color:#374151; }

/* ─── Table ───────────────────────────────────────────────────────────────── */
.log-table-wrap { background:#fff; border-radius:0 0 var(--radius-xl) var(--radius-xl); overflow:hidden; box-shadow:var(--shadow-xl); }
.tbl-log { width:100%; border-collapse:collapse; }
.tbl-log thead th { background:#f8fafc; color:#64748b; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; padding:13px 16px; border-bottom:2px solid #e2e8f0; white-space:nowrap; }
.tbl-log tbody td { padding:14px 16px; border-bottom:1px solid #f1f5f9; font-size:13.5px; color:#1e293b; }
.tbl-log tbody tr:hover { background:#f0fdf4; }
.tbl-log tbody tr:last-child td { border-bottom:none; }

/* Badge aksi peminjaman */
.aksi-badge { display:inline-flex; align-items:center; gap:5px; padding:4px 11px; border-radius:var(--radius-full); font-size:11px; font-weight:700; letter-spacing:0.3px; }
.aksi-AJUKAN    { background:#dbeafe; color:#1e40af; }
.aksi-SETUJUI   { background:#dcfce7; color:#166534; }
.aksi-TOLAK     { background:#fee2e2; color:#991b1b; }
.aksi-SERAH     { background:#fef3c7; color:#92400e; }
.aksi-KEMBALI   { background:#d1fae5; color:#065f46; }
.aksi-EXPIRED   { background:#f3f4f6; color:#6b7280; }
.aksi-BATAL     { background:#fce7f3; color:#9d174d; }
.aksi-default   { background:#e5e7eb; color:#374151; }

.time-cell { font-family:'JetBrains Mono',monospace; font-size:12px; color:#6b7280; }
.id-cell   { font-family:'JetBrains Mono',monospace; font-size:12px; font-weight:700; color:#374151; }
.user-chip-sm { display:inline-flex; align-items:center; gap:6px; }
.user-avatar-sm { width:24px; height:24px; border-radius:50%; background:#dcfce7; color:#059669; display:flex; align-items:center; justify-content:center; font-size:10px; font-weight:800; flex-shrink:0; }

/* Pagination */
.pagination-bar { display:flex; justify-content:space-between; align-items:center; padding:16px 24px; background:#f8fafc; border-top:1px solid #e2e8f0; flex-wrap:wrap; gap:10px; }
.pagination-info { font-size:13px; color:#6b7280; }
.pagination-btns { display:flex; gap:8px; align-items:center; }
.btn-page { padding:8px 14px; border:1px solid #e2e8f0; border-radius:var(--radius-md); font-size:13px; font-weight:600; color:#374151; background:#fff; text-decoration:none; display:flex; align-items:center; gap:5px; transition:all 0.2s; cursor:pointer; }
.btn-page:hover:not(.disabled) { border-color:#059669; color:#059669; background:#f0fdf4; }
.btn-page.disabled { opacity:0.4; cursor:not-allowed; pointer-events:none; }

.empty-state { padding:60px 20px; text-align:center; color:#9ca3af; }
.empty-state-icon { font-size:48px; margin-bottom:16px; opacity:0.4; }
.empty-state-title { font-size:16px; font-weight:600; color:#6b7280; margin-bottom:6px; }


@keyframes slideUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
/* Print */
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

<!-- Flash message dari aksi sebelumnya -->
<?php if (isset($_SESSION['flash'])): ?>
  <div class="alert alert-info" data-auto-close>
    <span class="alert-icon"><i class="bi bi-info-circle-fill"></i></span>
    <span><?= $_SESSION['flash'] ?></span>
  </div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<!-- PRINT AREA -->
<div id="printArea">
  <div class="print-header">
    <h2>Log Aktivitas Peminjaman</h2>
    <p>SiPinjam Desa &mdash; Dicetak: <?= date('d/m/Y H:i') ?><?= $search ? ' | Filter: "'.htmlspecialchars($search).'"' : '' ?></p>
    <p>Total: <?= $totalData ?> record</p>
  </div>
  <table class="print-table">
    <thead><tr><th>Waktu</th><th>ID Peminjaman</th><th>Aksi</th><th>Dilakukan Oleh</th><th>Catatan</th></tr></thead>
    <tbody>
      <?php foreach ($dataAll as $r): ?>
      <tr>
        <td><?= htmlspecialchars($r['waktu']) ?></td>
        <td>#<?= (int)$r['id_peminjaman'] ?></td>
        <td><?= htmlspecialchars($r['aksi']) ?></td>
        <td><?= htmlspecialchars($r['username']) ?></td>
        <td><?= htmlspecialchars($r['catatan'] ?? '-') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>


<div class="log-container">
  <!-- Header dengan statistik jumlah data dan halaman aktif -->
  <div class="log-header">
    <div class="log-header-badge"><i class="bi bi-arrow-left-right"></i> RIWAYAT PEMINJAMAN</div>
    <h2 class="log-header-title">Log Aktivitas Peminjaman</h2>
    <p class="log-header-sub">Rekam jejak seluruh aktivitas peminjaman alat inventaris desa</p>
    <div class="log-stats">
      <!-- Total keseluruhan record -->
      <div class="log-stat-item">
        <div class="log-stat-num"><?= $totalData ?></div>
        <div class="log-stat-lbl">Total record</div>
      </div>
      <!-- Halaman aktif dari total halaman -->
      <div class="log-stat-item">
        <div class="log-stat-num"><?= $page ?> / <?= $totalPages ?></div>
        <div class="log-stat-lbl">Halaman</div>
      </div>
    </div>
  </div>

  <!-- Search bar dan filter limit per halaman -->
  <div class="log-search-wrap">
    <form method="get" style="margin:0;">
      <div class="search-row">
        <div class="search-input-wrap">
          <i class="bi bi-search search-icon"></i>
          <!-- Filter berdasarkan username, aksi, atau ID peminjaman -->
          <input type="text" name="search" class="search-input"
                 value="<?= htmlspecialchars($search) ?>"
                 placeholder="Cari username, aksi, atau ID peminjaman...">
        </div>
        <!-- Dropdown pilih jumlah data per halaman -->
        <select name="limit" class="limit-select">
          <?php foreach ($allowedLimits as $l): ?>
            <option value="<?= $l ?>" <?= $limit == $l ? 'selected' : '' ?>><?= $l ?>/hal</option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-search">
          <i class="bi bi-search"></i> Cari
        </button>
        <a href="log_peminjaman.php" class="btn-reset">
          <i class="bi bi-arrow-repeat"></i> Reset
        </a>
      </div>
    </form>
  </div>

  <!-- Tabel data log peminjaman -->
  <div class="log-table-wrap">
    <div style="overflow-x:auto;">
      <table class="tbl-log">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>ID Peminjaman</th>
            <th>Aksi</th>
            <th>Dilakukan Oleh</th>
            <th>Catatan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($data)): ?>
            <!-- Empty state jika tidak ada data -->
            <tr>
              <td colspan="5">
                <div class="empty-state">
                  <div class="empty-state-icon"><i class="bi bi-arrow-left-right"></i></div>
                  <div class="empty-state-title">Belum ada data log peminjaman</div>
                  <div style="font-size:13px;"><?= !empty($search) ? 'Tidak ada hasil untuk "'.htmlspecialchars($search).'"' : 'Log aktivitas peminjaman akan muncul di sini' ?></div>
                </div>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($data as $row): ?>
              <?php
              // Tentukan class CSS badge berdasarkan jenis aksi peminjaman
              $aksiClass = match(strtoupper($row['aksi'])) {
                'AJUKAN'  => 'aksi-AJUKAN',
                'SETUJUI' => 'aksi-SETUJUI',
                'TOLAK'   => 'aksi-TOLAK',
                'SERAH'   => 'aksi-SERAH',
                'KEMBALI' => 'aksi-KEMBALI',
                'EXPIRED' => 'aksi-EXPIRED',
                'BATAL'   => 'aksi-BATAL',
                default   => 'aksi-default',
              };
              ?>
            <tr>
              <!-- Kolom waktu kejadian -->
              <td class="time-cell"><?= htmlspecialchars($row['waktu']) ?></td>
              <!-- Kolom ID peminjaman -->
              <td class="id-cell">#<?= (int)$row['id_peminjaman'] ?></td>
              <!-- Badge aksi dengan warna berbeda tiap jenis -->
              <td>
                <span class="aksi-badge <?= $aksiClass ?>">
                  <?= htmlspecialchars($row['aksi']) ?>
                </span>
              </td>
              <!-- Kolom username dengan avatar inisial -->
              <td>
                <div class="user-chip-sm">
                  <div class="user-avatar-sm"><?= strtoupper(substr($row['username'], 0, 1)) ?></div>
                  <span><?= htmlspecialchars($row['username']) ?></span>
                </div>
              </td>
              <!-- Catatan tambahan (opsional) -->
              <td style="color:#6b7280;font-size:12.5px;"><?= htmlspecialchars($row['catatan'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination bar (hanya tampil jika ada lebih dari 1 halaman) -->
    <?php if ($totalPages > 1): ?>
    <?php
    // Bangun URL untuk tombol Sebelumnya dan Selanjutnya
    $qPrev = $_GET; $qPrev['page'] = max(1, $page - 1);
    $urlPrev = '?' . http_build_query(array_filter($qPrev, fn($v) => $v !== "" && $v !== null));

    $qNext = $_GET; $qNext['page'] = min($totalPages, $page + 1);
    $urlNext = '?' . http_build_query(array_filter($qNext, fn($v) => $v !== "" && $v !== null));
    ?>
    <div class="pagination-bar">
      <!-- Info halaman dan total data -->
      <div class="pagination-info">
        Menampilkan <strong><?= ($offset + 1) ?>–<?= min($offset + $limit, $totalData) ?></strong>
        dari <strong><?= $totalData ?></strong> record
      </div>
      <!-- Tombol navigasi halaman -->
      <div class="pagination-btns">
        <a href="<?= $urlPrev ?>" class="btn-page <?= $page <= 1 ? 'disabled' : '' ?>">
          <i class="bi bi-arrow-left"></i> Sebelumnya
        </a>
        <span style="font-size:13px;color:#6b7280;padding:0 6px;">
          <?= $page ?> / <?= $totalPages ?>
        </span>
        <a href="<?= $urlNext ?>" class="btn-page <?= $page >= $totalPages ? 'disabled' : '' ?>">
          Selanjutnya <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
function printLog() { window.print(); }
</script>

<?php include "../config/layout_bottom.php"; ?>
