<?php
// admin/akun/list.php
// Halaman manajemen akun dengan fitur pencarian (username, nama, NIK)
// dan filter berdasarkan role (ADMIN, PETUGAS, USER)
require_once "../../config/auth_check.php";
requireRole("ADMIN");

// ─── Parameter pencarian dan filter ───────────────────────────────────────────
$search     = trim($_GET['search'] ?? '');
$filterRole = $_GET['role'] ?? '';

// ─── Pagination & limit ───────────────────────────────────────────────────────
$allowedLimits = [10, 20, 50, 100];
$limit = (int)($_GET['limit'] ?? 10);
if (!in_array($limit, $allowedLimits, true)) $limit = 10;
$page   = max(1, (int)($_GET['page'] ?? 1));

// ─── Bangun kondisi WHERE dinamis ─────────────────────────────────────────────
$where  = [];
$params = [];

// Filter pencarian: username, nama warga, atau NIK
if ($search !== '') {
    $where[]  = "(u.username LIKE ? OR w.nama LIKE ? OR w.nik LIKE ?)";
    $kw       = "%{$search}%";
    $params   = array_merge($params, [$kw, $kw, $kw]);
}

// Filter role
if (in_array($filterRole, ['ADMIN','PETUGAS','USER'])) {
    $where[]  = "u.role = ?";
    $params[] = $filterRole;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ─── Hitung total data untuk pagination ───────────────────────────────────────
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users u LEFT JOIN warga w ON u.id_warga = w.id_warga {$whereSQL}");
$countStmt->execute($params);
$totalData  = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalData / $limit));
if ($page > $totalPages) { $page = $totalPages; }
$offset = ($page - 1) * $limit;

// ─── Ambil data dengan pagination ─────────────────────────────────────────────
$dataStmt = $pdo->prepare("
    SELECT u.*, w.nama, w.nik
    FROM users u
    LEFT JOIN warga w ON u.id_warga = w.id_warga
    {$whereSQL}
    ORDER BY u.role ASC, u.id_user DESC
    LIMIT {$limit} OFFSET {$offset}
");
$dataStmt->execute($params);
$data = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle    = "Manajemen Akun";
$pageSubtitle = "Kelola akun warga, petugas, dan admin";
$topbarActions = '<a href="tambah_akun.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Tambah Akun</a>';
include "../../config/layout_admin_top.php";

// Helper: bangun query string dengan override parameter tertentu
function build_qs(array $overrides = []): string {
    $q = array_merge($_GET, $overrides);
    foreach ($q as $k => $v) {
        if ($v === "" || $v === null) unset($q[$k]);
    }
    return http_build_query($q);
}
?>

<?php if (isset($_SESSION['flash'])): ?>
  <div class="alert alert-info" data-auto-close>
    <span class="alert-icon"><i class="bi bi-info-circle-fill"></i></span>
    <span><?= $_SESSION['flash']; ?></span>
  </div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<!-- ─── Filter Bar (Pencarian + Filter Role + Limit) ─────────────────────── -->
<div class="card" style="margin-bottom:14px;">
  <div class="card-body-custom" style="padding:16px 20px;">
    <form method="GET">
      <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">

        <!-- Input pencarian -->
        <div style="flex:2;min-width:200px;">
          <label style="font-size:12px;font-weight:600;color:var(--gray-500);margin-bottom:5px;display:block;">
            <i class="bi bi-search"></i> Cari Akun
          </label>
          <input
            type="text"
            name="search"
            class="form-control"
            placeholder="Username, nama, atau NIK..."
            value="<?= htmlspecialchars($search) ?>"
          >
        </div>

        <!-- Filter role -->
        <div style="min-width:160px;">
          <label style="font-size:12px;font-weight:600;color:var(--gray-500);margin-bottom:5px;display:block;">
            <i class="bi bi-shield-fill"></i> Filter Role
          </label>
          <select name="role" class="form-select">
            <option value="">Semua Role</option>
            <?php foreach (['ADMIN','PETUGAS','USER'] as $r): ?>
              <option value="<?= $r ?>" <?= $filterRole === $r ? 'selected' : '' ?>><?= $r ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Jumlah per halaman -->
        <div style="min-width:140px;">
          <label style="font-size:12px;font-weight:600;color:var(--gray-500);margin-bottom:5px;display:block;">
            <i class="bi bi-list"></i> Tampilkan
          </label>
          <select name="limit" class="form-select">
            <?php foreach ($allowedLimits as $l): ?>
              <option value="<?= $l ?>" <?= $limit == $l ? 'selected' : '' ?>><?= $l ?> / halaman</option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Tombol aksi filter -->
        <div style="display:flex;gap:8px;align-self:flex-end;">
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-funnel"></i> Terapkan
          </button>
          <a href="list.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-clockwise"></i> Reset
          </a>
        </div>

        <!-- Info jumlah hasil -->
        <div style="margin-left:auto;font-size:13px;color:var(--gray-500);align-self:center;">
          Menampilkan <strong><?= count($data) ?></strong> dari
          <strong><?= $totalData ?></strong> data ·
          Halaman <strong><?= $page ?></strong>/<strong><?= $totalPages ?></strong>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- ─── Tabel Akun ─────────────────────────────────────────────────────────── -->
<div class="card">
  <div class="card-body-custom">
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Username</th>
            <th>Role</th>
            <th>Nama</th>
            <th>NIK</th>
            <th>Status</th>
            <th>Blokir Sampai</th>
            <th style="text-align:center;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($data)): ?>
            <tr><td colspan="8"><div class="empty-state">
              <span class="empty-state-icon"><i class="bi bi-person-gear"></i></span>
              <span class="empty-state-text">
                <?= ($search || $filterRole) ? 'Tidak ada akun yang cocok dengan filter' : 'Belum ada data akun' ?>
              </span>
            </div></td></tr>
          <?php endif; ?>
          <?php $no = 1; foreach ($data as $row): ?>
            <tr>
              <td style="color:var(--gray-500);font-size:12px;"><?= $no++ ?></td>
              <td style="font-weight:600;"><?= htmlspecialchars($row['username']) ?></td>
              <td>
                <?php
                  // Warna dan icon badge sesuai role
                  $roleColor = match($row['role']) {
                    'ADMIN'   => 'badge-danger',
                    'PETUGAS' => 'badge-warning',
                    'USER'    => 'badge-primary',
                    default   => 'badge-gray'
                  };
                  $roleIcon = match($row['role']) {
                    'ADMIN'   => 'bi-shield-fill',
                    'PETUGAS' => 'bi-person-badge-fill',
                    'USER'    => 'bi-person-fill',
                    default   => 'bi-person'
                  };
                ?>
                <span class="badge <?= $roleColor ?>">
                  <i class="bi <?= $roleIcon ?>"></i> <?= $row['role'] ?>
                </span>
              </td>
              <td><?= $row['nama'] ? htmlspecialchars($row['nama']) : '-' ?></td>
              <td>
                <?= $row['nik']
                  ? '<code style="background:var(--gray-100);padding:2px 6px;border-radius:4px;font-size:11px;">'.htmlspecialchars($row['nik']).'</code>'
                  : '-' ?>
              </td>
              <td>
                <!-- Badge status akun -->
                <span class="badge <?= $row['status'] == 'AKTIF' ? 'badge-success' : 'badge-gray' ?>">
                  <i class="bi bi-<?= $row['status'] == 'AKTIF' ? 'check-circle' : 'ban' ?>"></i>
                  <?= $row['status'] ?>
                </span>
              </td>
              <td style="font-size:12.5px;">
                <?= $row['blokir_sampai'] ?? '<span style="color:var(--gray-300);">-</span>' ?>
              </td>
              <td style="text-align:center;">
                <div style="display:inline-flex;gap:6px;">
                  <a href="edit.php?id=<?= $row['id_user'] ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil-square"></i>
                  </a>
                  <?php if ($row['status'] == 'AKTIF'): ?>
                    <a href="blokir.php?id=<?= $row['id_user'] ?>"
                       class="btn btn-warning btn-sm"
                       onclick="return confirm('Blokir akun ini?')">
                      <i class="bi bi-ban"></i>
                    </a>
                  <?php else: ?>
                    <a href="buka_blokir.php?id=<?= $row['id_user'] ?>"
                       class="btn btn-success btn-sm"
                       onclick="return confirm('Buka blokir akun ini?')">
                      <i class="bi bi-check-circle"></i>
                    </a>
                  <?php endif; ?>
                  <a href="hapus.php?id=<?= $row['id_user'] ?>"
                     class="btn btn-outline-danger btn-sm"
                     onclick="return confirm('Yakin hapus akun ini?')">
                    <i class="bi bi-trash"></i>
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ─── Navigasi Halaman ───────────────────────────────────────────────────── -->
<?php if ($totalPages > 1): ?>
  <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px;gap:10px;flex-wrap:wrap;">
    <a class="btn btn-outline-secondary btn-sm <?= $page <= 1 ? 'disabled' : '' ?>"
       href="?<?= build_qs(['page' => max(1, $page - 1)]) ?>">
      <i class="bi bi-arrow-left"></i> Sebelumnya
    </a>
    <div style="font-size:13px;color:var(--gray-500);">
      Halaman <?= $page ?> dari <?= $totalPages ?>
    </div>
    <a class="btn btn-outline-secondary btn-sm <?= $page >= $totalPages ? 'disabled' : '' ?>"
       href="?<?= build_qs(['page' => min($totalPages, $page + 1)]) ?>">
      Selanjutnya <i class="bi bi-arrow-right"></i>
    </a>
  </div>
<?php endif; ?>

<div style="margin-top:16px;">
  <a href="../dashboard.php" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left"></i> Kembali Dashboard
  </a>
</div>

<?php include "../../config/layout_bottom.php"; ?>
