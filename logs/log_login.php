<?php
// logs/log_login.php
// Halaman log aktivitas login & logout seluruh pengguna
// Hanya bisa diakses oleh role ADMIN
require_once "../config/auth_check.php";
requireRole("ADMIN");

// ─── PARAMETER ────────────────────────────────────────────────────────────────
$search     = $_GET["search"] ?? "";
$filterAksi = $_GET["aksi"]   ?? "";
$filterRole = $_GET["role"]   ?? "";
$allowedLimits = [10, 20, 50, 100];
$limit = (int)($_GET["limit"] ?? 10);
if (!in_array($limit, $allowedLimits)) $limit = 10;
$page   = max(1, (int)($_GET["page"] ?? 1));
$offset = ($page - 1) * $limit;

// ─── QUERY BASE ───────────────────────────────────────────────────────────────
$where  = [];
$params = [];

if (!empty($search)) {
    $where[] = "(ll.username LIKE ? OR ll.ip_address LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}
if (!empty($filterAksi)) {
    $where[] = "ll.aksi = ?";
    $params[] = $filterAksi;
}
if (!empty($filterRole)) {
    $where[] = "ll.role = ?";
    $params[] = $filterRole;
}

$whereSQL = count($where) ? " WHERE " . implode(" AND ", $where) : "";

// Hitung total
$stmtC = $pdo->prepare("SELECT COUNT(*) FROM log_login ll" . $whereSQL);
$stmtC->execute($params);
$totalData  = (int)$stmtC->fetchColumn();
$totalPages = max(1, (int)ceil($totalData / $limit));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $limit; }

// Ambil data halaman ini
$sql = "SELECT ll.*, u.role AS role_current FROM log_login ll
        LEFT JOIN users u ON ll.id_user = u.id_user"
       . $whereSQL . " ORDER BY ll.waktu DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Semua untuk print (tanpa limit)
$sqlAll = "SELECT ll.* FROM log_login ll" . $whereSQL . " ORDER BY ll.waktu DESC";
$stmtAll = $pdo->prepare($sqlAll);
$stmtAll->execute($params);
$dataAll = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

// ─── STATISTIK ────────────────────────────────────────────────────────────────
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(aksi='LOGIN') AS total_login,
        SUM(aksi='LOGOUT') AS total_logout,
        SUM(aksi='LOGIN_GAGAL') AS total_gagal,
        COUNT(DISTINCT id_user) AS unique_users
    FROM log_login
    WHERE DATE(waktu) = CURDATE()
")->fetch(PDO::FETCH_ASSOC);

// ─── SETUP HALAMAN ────────────────────────────────────────────────────────────
$pageTitle    = "Log Login & Logout";
$pageSubtitle = "Riwayat aktivitas masuk dan keluar pengguna";
$topbarActions = '<button onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Print</button>';
$extraHead = <<<HTML
<style>
/* ─── Header ──────────────────────────────────────────────────────────────── */
.log-header {
  background: linear-gradient(135deg, #1d4ed8 0%, #1e3a8a 60%, #172554 100%);
  border-radius: var(--radius-xl) var(--radius-xl) 0 0;
  padding: 28px 32px 36px; position: relative; overflow: hidden;
}
.log-header::before { content:''; position:absolute; top:-30px; right:-30px; width:180px; height:180px; border-radius:50%; background:rgba(255,255,255,0.06); }
.log-header::after  { content:''; position:absolute; bottom:-20px; left:20px; width:100px; height:100px; border-radius:50%; background:rgba(255,255,255,0.04); }
.log-header-badge { display:inline-flex; align-items:center; gap:6px; background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); border-radius:var(--radius-full); padding:4px 12px; font-size:11px; font-weight:600; color:rgba(255,255,255,0.85); margin-bottom:12px; letter-spacing:0.5px; position:relative; z-index:1; }
.log-header-title { font-size:22px; font-weight:700; color:#fff; margin:0 0 4px; position:relative; z-index:1; }
.log-header-sub   { font-size:13px; color:rgba(255,255,255,0.7); margin:0 0 16px; position:relative; z-index:1; }
.log-stats { display:flex; gap:12px; position:relative; z-index:1; flex-wrap:wrap; }
.log-stat-item { background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.15); border-radius:var(--radius-md); padding:10px 16px; min-width:90px; }
.log-stat-num  { font-size:20px; font-weight:800; color:#fff; font-family:'JetBrains Mono',monospace; line-height:1; }
.log-stat-lbl  { font-size:11px; color:rgba(255,255,255,0.65); margin-top:2px; }

/* ─── Filter bar ──────────────────────────────────────────────────────────── */
.log-filter-wrap { background:#fff; padding:18px 24px; border-bottom:1px solid #f1f5f9; }
.filter-row { display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; }
.filter-field { display:flex; flex-direction:column; gap:4px; }
.filter-field.grow { flex:1; min-width:160px; }
.filter-label-sm { font-size:11px; font-weight:600; color:#6b7280; text-transform:uppercase; letter-spacing:0.4px; }
.filter-input-wrap { position:relative; }
.filter-search-icon { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#9ca3af; font-size:14px; pointer-events:none; }
.filter-input { width:100%; padding:10px 14px 10px 38px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:13px; font-family:inherit; outline:none; transition:border-color 0.2s; background:#fafafa; box-sizing:border-box; }
.filter-input:focus { border-color:#1d4ed8; background:#fff; }
.filter-select { padding:10px 14px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:13px; font-family:inherit; background:#fafafa; color:#374151; outline:none; cursor:pointer; transition:border-color 0.2s; }
.filter-select:focus { border-color:#1d4ed8; }
.btn-filter { padding:10px 18px; background:linear-gradient(135deg,#1d4ed8,#1e3a8a); color:#fff; border:none; border-radius:var(--radius-md); font-size:13px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px; transition:all 0.2s; white-space:nowrap; }
.btn-filter:hover { opacity:0.88; }
.btn-reset { padding:10px 14px; background:#f3f4f6; color:#6b7280; border:none; border-radius:var(--radius-md); font-size:13px; font-weight:600; text-decoration:none; display:flex; align-items:center; gap:5px; white-space:nowrap; transition:all 0.2s; cursor:pointer; }
.btn-reset:hover { background:#e5e7eb; color:#374151; }

/* ─── Table ───────────────────────────────────────────────────────────────── */
.log-table-wrap { background:#fff; border-radius:0 0 var(--radius-xl) var(--radius-xl); overflow:hidden; box-shadow:var(--shadow-xl); }
.tbl-log { width:100%; border-collapse:collapse; }
.tbl-log thead th { background:#f8fafc; color:#64748b; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; padding:13px 16px; border-bottom:2px solid #e2e8f0; white-space:nowrap; }
.tbl-log tbody td { padding:12px 16px; border-bottom:1px solid #f1f5f9; font-size:13px; color:#1e293b; vertical-align:middle; }
.tbl-log tbody tr:hover { background:#eff6ff; }
.tbl-log tbody tr:last-child td { border-bottom:none; }

/* Badge aksi */
.aksi-badge { display:inline-flex; align-items:center; gap:5px; padding:4px 11px; border-radius:var(--radius-full); font-size:11px; font-weight:700; letter-spacing:0.3px; white-space:nowrap; }
.aksi-LOGIN       { background:#dcfce7; color:#166534; }
.aksi-LOGOUT      { background:#dbeafe; color:#1e40af; }
.aksi-LOGIN_GAGAL { background:#fee2e2; color:#991b1b; }

/* Badge role */
.role-badge { display:inline-flex; align-items:center; gap:4px; padding:3px 9px; border-radius:var(--radius-full); font-size:10px; font-weight:700; letter-spacing:0.3px; }
.role-ADMIN   { background:#fce7f3; color:#9d174d; }
.role-PETUGAS { background:#fef3c7; color:#92400e; }
.role-USER    { background:#e0f2fe; color:#0369a1; }
.role-null    { background:#f3f4f6; color:#6b7280; }

/* User cell */
.user-chip-sm { display:inline-flex; align-items:center; gap:7px; }
.user-avatar-sm { width:26px; height:26px; border-radius:50%; background:#dbeafe; color:#1d4ed8; display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:800; flex-shrink:0; }
.user-avatar-sm.gagal { background:#fee2e2; color:#dc2626; }

/* IP / UA cell */
.ip-cell { font-family:'JetBrains Mono',monospace; font-size:12px; color:#6b7280; }
.ua-cell { font-size:11.5px; color:#9ca3af; max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.time-cell { font-family:'JetBrains Mono',monospace; font-size:12px; color:#6b7280; }

/* Pagination */
.pagination-bar { display:flex; justify-content:space-between; align-items:center; padding:16px 24px; background:#f8fafc; border-top:1px solid #e2e8f0; flex-wrap:wrap; gap:10px; }
.pagination-info { font-size:13px; color:#6b7280; }
.pagination-btns { display:flex; gap:8px; align-items:center; }
.btn-page { padding:8px 14px; border:1px solid #e2e8f0; border-radius:var(--radius-md); font-size:13px; font-weight:600; color:#374151; background:#fff; text-decoration:none; display:flex; align-items:center; gap:5px; transition:all 0.2s; }
.btn-page:hover:not(.disabled) { border-color:#1d4ed8; color:#1d4ed8; background:#eff6ff; }
.btn-page.disabled { opacity:0.4; cursor:not-allowed; pointer-events:none; }

.empty-state { padding:60px 20px; text-align:center; color:#9ca3af; }
.empty-state-icon { font-size:48px; margin-bottom:16px; opacity:0.4; }
.empty-state-title { font-size:16px; font-weight:600; color:#6b7280; margin-bottom:6px; }

/* ─── Print ───────────────────────────────────────────────────────────────── */
#printArea { display:none; }
@media print {
  body * { visibility:hidden; }
  #printArea, #printArea * { visibility:visible; }
  #printArea { display:block !important; position:fixed; top:0; left:0; width:100%; }
  .print-table { width:100%; border-collapse:collapse; font-size:10px; }
  .print-table th, .print-table td { border:1px solid #ccc; padding:4px 7px; text-align:left; }
  .print-table th { background:#e5e7eb; font-weight:700; }
  .print-header h2 { font-size:15px; margin:0 0 3px; }
  .print-header p  { font-size:10px; color:#666; margin:2px 0; }
}
</style>
HTML;
include "../config/layout_admin_top.php";
?>

<!-- PRINT AREA -->
<div id="printArea">
  <div class="print-header">
    <h2>Log Aktivitas Login &amp; Logout</h2>
    <p>SiPinjam Desa &mdash; Dicetak: <?= date('d/m/Y H:i') ?></p>
    <p>Total: <?= $totalData ?> record<?= $filterAksi ? ' | Aksi: '.$filterAksi : '' ?><?= $filterRole ? ' | Role: '.$filterRole : '' ?><?= $search ? ' | Cari: "'.$search.'"' : '' ?></p>
  </div>
  <br>
  <table class="print-table">
    <thead>
      <tr><th>Waktu</th><th>Username</th><th>Aksi</th><th>Role</th><th>IP Address</th><th>Device/Browser</th><th>Keterangan</th></tr>
    </thead>
    <tbody>
      <?php foreach ($dataAll as $r): ?>
      <tr>
        <td><?= htmlspecialchars($r['waktu']) ?></td>
        <td><?= htmlspecialchars($r['username']) ?></td>
        <td><?= htmlspecialchars($r['aksi']) ?></td>
        <td><?= htmlspecialchars($r['role'] ?? '-') ?></td>
        <td><?= htmlspecialchars($r['ip_address'] ?? '-') ?></td>
        <td><?= htmlspecialchars(substr($r['user_agent'] ?? '-', 0, 80)) ?></td>
        <td><?= htmlspecialchars($r['keterangan'] ?? '-') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- MAIN CONTENT -->
<div class="log-container">

  <!-- Header dengan statistik hari ini -->
  <div class="log-header">
    <div class="log-header-badge"><i class="bi bi-shield-lock-fill"></i> LOG AKSES SISTEM</div>
    <h2 class="log-header-title">Log Login &amp; Logout</h2>
    <p class="log-header-sub">Rekam jejak aktivitas masuk dan keluar seluruh pengguna sistem</p>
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
        <div class="log-stat-num"><?= (int)($stats['total_login'] ?? 0) ?></div>
        <div class="log-stat-lbl">Login hari ini</div>
      </div>
      <div class="log-stat-item">
        <div class="log-stat-num"><?= (int)($stats['total_gagal'] ?? 0) ?></div>
        <div class="log-stat-lbl">Gagal hari ini</div>
      </div>
      <div class="log-stat-item">
        <div class="log-stat-num"><?= (int)($stats['unique_users'] ?? 0) ?></div>
        <div class="log-stat-lbl">User unik hari ini</div>
      </div>
    </div>
  </div>

  <!-- Filter bar -->
  <div class="log-filter-wrap">
    <form method="get" style="margin:0;">
      <div class="filter-row">
        <div class="filter-field grow">
          <label class="filter-label-sm"><i class="bi bi-search"></i> Cari Username / IP</label>
          <div class="filter-input-wrap">
            <i class="bi bi-search filter-search-icon"></i>
            <input type="text" name="search" class="filter-input"
                   placeholder="Username atau IP address..."
                   value="<?= htmlspecialchars($search) ?>">
          </div>
        </div>
        <div class="filter-field">
          <label class="filter-label-sm"><i class="bi bi-activity"></i> Jenis Aksi</label>
          <select name="aksi" class="filter-select">
            <option value="">Semua Aksi</option>
            <option value="LOGIN"       <?= $filterAksi=='LOGIN'?'selected':'' ?>>✅ Login Berhasil</option>
            <option value="LOGOUT"      <?= $filterAksi=='LOGOUT'?'selected':'' ?>>🚪 Logout</option>
            <option value="LOGIN_GAGAL" <?= $filterAksi=='LOGIN_GAGAL'?'selected':'' ?>>❌ Login Gagal</option>
          </select>
        </div>
        <div class="filter-field">
          <label class="filter-label-sm"><i class="bi bi-person-badge"></i> Role</label>
          <select name="role" class="filter-select">
            <option value="">Semua Role</option>
            <option value="ADMIN"   <?= $filterRole=='ADMIN'?'selected':'' ?>>Admin</option>
            <option value="PETUGAS" <?= $filterRole=='PETUGAS'?'selected':'' ?>>Petugas</option>
            <option value="USER"    <?= $filterRole=='USER'?'selected':'' ?>>User</option>
          </select>
        </div>
        <div class="filter-field">
          <label class="filter-label-sm"><i class="bi bi-list-ol"></i> Per Halaman</label>
          <select name="limit" class="filter-select">
            <?php foreach ($allowedLimits as $l): ?>
              <option value="<?= $l ?>" <?= $limit==$l?'selected':'' ?>><?= $l ?>/hal</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-field" style="padding-bottom:0;">
          <label class="filter-label-sm">&nbsp;</label>
          <div style="display:flex;gap:8px;">
            <button type="submit" class="btn-filter"><i class="bi bi-funnel"></i> Filter</button>
            <a href="log_login.php" class="btn-reset"><i class="bi bi-arrow-repeat"></i> Reset</a>
          </div>
        </div>
      </div>
    </form>
  </div>

  <!-- Tabel -->
  <div class="log-table-wrap">
    <div style="overflow-x:auto;">
      <table class="tbl-log">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Username</th>
            <th>Aksi</th>
            <th>Role</th>
            <th>IP Address</th>
            <th>Device / Browser</th>
            <th>Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($data)): ?>
            <tr><td colspan="7">
              <div class="empty-state">
                <div class="empty-state-icon"><i class="bi bi-shield-lock"></i></div>
                <div class="empty-state-title">Belum ada data log akses</div>
                <div style="font-size:13px;">Log login dan logout pengguna akan muncul di sini</div>
              </div>
            </td></tr>
          <?php else: ?>
            <?php foreach ($data as $row): ?>
              <?php
              $aksi = strtoupper($row['aksi'] ?? '');
              $role = $row['role'] ?? null;
              $aksiClass = match($aksi) {
                'LOGIN'       => 'aksi-LOGIN',
                'LOGOUT'      => 'aksi-LOGOUT',
                'LOGIN_GAGAL' => 'aksi-LOGIN_GAGAL',
                default       => ''
              };
              $aksiIcon = match($aksi) {
                'LOGIN'       => '<i class="bi bi-box-arrow-in-right"></i>',
                'LOGOUT'      => '<i class="bi bi-box-arrow-right"></i>',
                'LOGIN_GAGAL' => '<i class="bi bi-x-circle"></i>',
                default       => ''
              };
              $roleClass = $role ? 'role-'.$role : 'role-null';
              $isGagal   = $aksi === 'LOGIN_GAGAL';
              // Parse user agent: ambil browser/OS utama
              $ua = $row['user_agent'] ?? '';
              $device = '';
              if (stripos($ua,'Mobile') !== false || stripos($ua,'Android') !== false) $device = '📱 ';
              elseif (stripos($ua,'Windows') !== false) $device = '🖥️ ';
              elseif (stripos($ua,'Mac') !== false) $device = '💻 ';
              elseif (stripos($ua,'Linux') !== false) $device = '🐧 ';
              $browser = '';
              if (stripos($ua,'Chrome') !== false && stripos($ua,'Edg') === false && stripos($ua,'OPR') === false) $browser = 'Chrome';
              elseif (stripos($ua,'Firefox') !== false) $browser = 'Firefox';
              elseif (stripos($ua,'Safari') !== false && stripos($ua,'Chrome') === false) $browser = 'Safari';
              elseif (stripos($ua,'Edg') !== false) $browser = 'Edge';
              elseif (stripos($ua,'OPR') !== false || stripos($ua,'Opera') !== false) $browser = 'Opera';
              else $browser = substr($ua, 0, 30);
              ?>
              <tr>
                <td class="time-cell"><?= htmlspecialchars($row['waktu']) ?></td>
                <td>
                  <div class="user-chip-sm">
                    <div class="user-avatar-sm <?= $isGagal ? 'gagal' : '' ?>">
                      <?= $isGagal ? '!' : strtoupper(substr($row['username'], 0, 1)) ?>
                    </div>
                    <span style="font-weight:<?= $isGagal ? '400' : '600' ?>;color:<?= $isGagal ? '#9ca3af' : '#1e293b' ?>;">
                      <?= htmlspecialchars($row['username']) ?>
                    </span>
                  </div>
                </td>
                <td>
                  <span class="aksi-badge <?= $aksiClass ?>">
                    <?= $aksiIcon ?>
                    <?= htmlspecialchars($row['aksi']) ?>
                  </span>
                </td>
                <td>
                  <?php if ($role): ?>
                    <span class="role-badge <?= $roleClass ?>"><?= htmlspecialchars($role) ?></span>
                  <?php else: ?>
                    <span style="color:#9ca3af;font-size:12px;">—</span>
                  <?php endif; ?>
                </td>
                <td class="ip-cell"><?= htmlspecialchars($row['ip_address'] ?? '—') ?></td>
                <td>
                  <span class="ua-cell" title="<?= htmlspecialchars($ua) ?>">
                    <?= $device . htmlspecialchars($browser ?: '—') ?>
                  </span>
                </td>
                <td style="color:#6b7280;font-size:12px;"><?= htmlspecialchars($row['keterangan'] ?? '—') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div class="pagination-bar">
      <div class="pagination-info">
        Menampilkan <strong><?= $totalData > 0 ? ($offset+1) : 0 ?>–<?= min($offset+$limit, $totalData) ?></strong>
        dari <strong><?= $totalData ?></strong> record
      </div>
      <?php if ($totalPages > 1):
        $qP = $_GET; $qP['page'] = max(1, $page-1);
        $urlP = '?' . http_build_query(array_filter($qP, fn($v) => $v !== "" && $v !== null));
        $qN = $_GET; $qN['page'] = min($totalPages, $page+1);
        $urlN = '?' . http_build_query(array_filter($qN, fn($v) => $v !== "" && $v !== null));
      ?>
      <div class="pagination-btns">
        <a href="<?= $urlP ?>" class="btn-page <?= $page<=1?'disabled':'' ?>">
          <i class="bi bi-arrow-left"></i> Sebelumnya
        </a>
        <span style="font-size:13px;color:#6b7280;padding:0 8px;"><?= $page ?> / <?= $totalPages ?></span>
        <a href="<?= $urlN ?>" class="btn-page <?= $page>=$totalPages?'disabled':'' ?>">
          Selanjutnya <i class="bi bi-arrow-right"></i>
        </a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include "../config/layout_bottom.php"; ?>
