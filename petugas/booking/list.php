<?php
// petugas/booking/list.php
// Daftar semua booking dengan filter status (PENDING / DISETUJUI / DITOLAK / EXPIRED)
// Petugas dapat menyetujui atau menolak booking dari halaman ini
require_once "../../config/auth_check.php";
requireRole("PETUGAS");

// Ambil filter status dari URL, default kosong (tampil semua)
$status = $_GET["status"] ?? "";

// Pagination + limit
$allowedLimits = [10, 20, 50, 100];
$limit = (int)($_GET['limit'] ?? 10);
if (!in_array($limit, $allowedLimits, true)) $limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

$where  = "WHERE 1";
$params = [];
if ($status) { $where .= " AND b.status=?"; $params[] = $status; }

// Count
$sqlCount = "SELECT COUNT(*) FROM booking b $where";
$stmtC = $pdo->prepare($sqlCount);
$stmtC->execute($params);
$totalData = (int)$stmtC->fetchColumn();
$totalPages = max(1, (int)ceil($totalData / $limit));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $limit; }

// Data (cek sudah dipinjam via subquery)
$sql = "
  SELECT b.*, u.username, w.nama,
    (SELECT COUNT(*) FROM peminjaman p WHERE p.id_booking=b.id_booking) AS sudah_dipinjam
  FROM booking b
  JOIN users u ON b.id_user=u.id_user
  LEFT JOIN warga w ON u.id_warga=w.id_warga
  $where
  ORDER BY b.id_booking DESC
  LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
$now = new DateTime();

// Logika batas expired:
// durasi < 2 hari → expired saat waktu_selesai
// durasi >= 2 hari → expired 2 hari setelah waktu_mulai
function hitungBatasExpired($waktu_mulai, $waktu_selesai) {
    $mulai   = new DateTime($waktu_mulai);
    $selesai = new DateTime($waktu_selesai);
    $durasi  = (int)$mulai->diff($selesai)->days;
    if ($durasi < 2) return clone $selesai;
    $b = clone $mulai;
    $b->modify('+2 days');
    return $b;
}

$pageTitle    = "Booking Masuk";
$pageSubtitle = "Kelola dan proses booking dari warga";
include "../../config/layout_petugas_top.php";

function build_qs(array $overrides = []): string {
  $q = array_merge($_GET, $overrides);
  foreach ($q as $k => $v) {
    if ($v === "" || $v === null) unset($q[$k]);
  }
  return http_build_query($q);
}
?>

<?php if (isset($_GET['success'])): ?>
  <div class="alert alert-success" data-auto-close>
    <span class="alert-icon"><i class="bi bi-check-circle-fill"></i></span>
    <span><?= htmlspecialchars($_GET['success']) ?></span>
  </div>
<?php endif; ?>

<?php if (isset($_GET['err'])): ?>
  <div class="alert alert-danger" data-auto-close>
    <span class="alert-icon"><i class="bi bi-exclamation-circle-fill"></i></span>
    <span>
      <?php
        $tgl = htmlspecialchars($_GET['tgl'] ?? '');
        echo match($_GET['err']) {
            'belumwaktu'    => "Waktu mulai booking belum tiba" . ($tgl ? " (mulai: {$tgl})" : "") . ". Tombol Pinjamkan hanya aktif setelah waktu mulai.",
            'status'        => "Status booking bukan DISETUJUI, tidak bisa dikonversi.",
            'sudahdiproses' => "Booking ini sudah pernah diproses menjadi peminjaman.",
            'notfound'      => "Booking tidak ditemukan.",
            'nodetail'      => "Detail alat booking tidak ditemukan.",
            'invalid'       => "ID booking tidak valid.",
            default         => htmlspecialchars($_GET['err'])
        };
      ?>
    </span>
  </div>
<?php endif; ?>

<div class="filter-bar">
  <form method="GET">
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
      <select name="status" class="form-select" style="max-width:200px;">
        <option value="">-- Semua Status --</option>
        <?php foreach (['PENDING','DISETUJUI','DITOLAK','DIBATALKAN','EXPIRED'] as $s): ?>
          <option value="<?= $s ?>" <?= $status == $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
      <select name="limit" class="form-select" style="max-width:180px;">
        <option value="10" <?= $limit==10?'selected':'' ?>>10 / halaman</option>
        <option value="20" <?= $limit==20?'selected':'' ?>>20 / halaman</option>
        <option value="50" <?= $limit==50?'selected':'' ?>>50 / halaman</option>
        <option value="100" <?= $limit==100?'selected':'' ?>>100 / halaman</option>
      </select>
      <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button>
      <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i> Reset</a>
      <div style="margin-left:auto;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <span style="font-size:12px;color:var(--gray-500);">Keterangan:</span>
        <span class="badge badge-success" style="font-size:11px;"><i class="bi bi-box-arrow-in-right"></i> Siap Pinjam</span>
        <span class="badge" style="background:var(--warning-light);color:#92400e;font-size:11px;"><i class="bi bi-clock"></i> Belum Waktunya</span>
      </div>
    </div>
  </form>
</div>


<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
  <div style="font-size:13px;color:var(--gray-500);">Menampilkan <strong><?= count($result) ?></strong> dari <strong><?= $totalData ?></strong> data</div>
  <div style="font-size:12.5px;color:var(--gray-500);">Halaman <strong><?= $page ?></strong> / <strong><?= $totalPages ?></strong></div>
</div>
<div class="card">
  <div class="card-body-custom" style="padding:0;">
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Warga</th>
            <th>Tgl Booking</th>
            <th>Waktu Mulai</th>
            <th>Waktu Selesai</th>
            <th>Batas Expired</th>
            <th>Tipe</th>
            <th>Status</th>
            <th style="text-align:center;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($result)): ?>
            <tr><td colspan="9">
              <div class="empty-state">
                <span class="empty-state-icon"><i class="bi bi-calendar-x"></i></span>
                <span class="empty-state-text">Tidak ada data booking</span>
              </div>
            </td></tr>
          <?php endif; ?>

          <?php foreach ($result as $row): ?>
            <?php
              $mulai         = new DateTime($row['waktu_mulai']);
              $selesai       = new DateTime($row['waktu_selesai']);
              $batasExpired  = hitungBatasExpired($row['waktu_mulai'], $row['waktu_selesai']);
              $waktuTiba     = ($now >= $mulai);
              $sudahDipinjam = ((int)$row['sudah_dipinjam'] > 0);
              $bisaPinjam    = ($row['status'] == 'DISETUJUI') && $waktuTiba && !$sudahDipinjam;
              $menunggu      = ($row['status'] == 'DISETUJUI') && !$waktuTiba && !$sudahDipinjam;
              $sisaExpired   = ($now < $batasExpired && in_array($row['status'], ['PENDING','DISETUJUI']))
                               ? $now->diff($batasExpired) : null;
              $rowBg = $bisaPinjam ? 'background:rgba(22,163,74,0.05);'
                     : ($row['status'] == 'EXPIRED' ? 'opacity:0.55;' : '');
            ?>
            <tr style="<?= $rowBg ?>">
              <td>
                <code style="background:var(--gray-100);padding:2px 8px;border-radius:4px;font-size:12px;">#<?= $row['id_booking'] ?></code>
              </td>
              <td>
                <div style="font-weight:600;font-size:13.5px;"><?= htmlspecialchars($row['nama'] ?? $row['username']) ?></div>
                <div style="font-size:12px;color:var(--gray-500);">@<?= htmlspecialchars($row['username']) ?></div>
              </td>
              <td style="font-size:13px;"><?= date('d M Y', strtotime($row['tanggal_booking'])) ?></td>

              <!-- Waktu Mulai -->
              <td>
                <div style="font-size:13px;font-weight:600;"><?= date('d M Y', strtotime($row['waktu_mulai'])) ?></div>
                <div style="font-size:11px;color:var(--gray-400);"><?= date('H:i', strtotime($row['waktu_mulai'])) ?></div>
                <?php if ($row['status'] == 'DISETUJUI' && !$sudahDipinjam): ?>
                  <div style="font-size:10.5px;font-weight:700;margin-top:2px;color:<?= $waktuTiba ? 'var(--success)' : 'var(--warning)' ?>;">
                    <?= $waktuTiba ? '✓ Sudah tiba' : '⏳ Belum tiba' ?>
                  </div>
                <?php endif; ?>
              </td>

              <!-- Waktu Selesai -->
              <td>
                <div style="font-size:13px;font-weight:600;"><?= date('d M Y', strtotime($row['waktu_selesai'])) ?></div>
                <div style="font-size:11px;color:var(--gray-400);"><?= date('H:i', strtotime($row['waktu_selesai'])) ?></div>
              </td>

              <!-- Batas Expired -->
              <td>
                <div style="font-size:12px;font-weight:600;color:<?= ($now >= $batasExpired && in_array($row['status'], ['PENDING','DISETUJUI'])) ? 'var(--danger)' : 'var(--gray-700)' ?>;">
                  <?= $batasExpired->format('d M Y') ?>
                  <div style="font-size:11px;font-weight:400;"><?= $batasExpired->format('H:i') ?></div>
                </div>
                <?php if ($sisaExpired): ?>
                  <div style="font-size:10.5px;color:var(--warning);margin-top:1px;">
                    ⏳ <?= $sisaExpired->days ?>h <?= $sisaExpired->h ?>j lagi
                  </div>
                <?php endif; ?>
              </td>

              <td><span class="badge badge-gray"><?= $row['tipe_durasi'] ?></span></td>

              <!-- Status -->
              <td>
                <span class="badge status-<?= $row['status'] ?>"><?= $row['status'] ?></span>
                <?php if ($bisaPinjam): ?>
                  <div style="font-size:10px;color:var(--success);font-weight:700;margin-top:3px;">● Siap diproses</div>
                <?php elseif ($sudahDipinjam && $row['status'] == 'DISETUJUI'): ?>
                  <div style="font-size:10px;color:var(--info);font-weight:700;margin-top:3px;">✓ Sudah dipinjam</div>
                <?php elseif ($menunggu): ?>
                  <div style="font-size:10px;color:var(--warning);font-weight:600;margin-top:3px;">⏳ Menunggu waktu</div>
                <?php endif; ?>
              </td>

              <!-- Aksi -->
              <td style="text-align:center;">
                <div style="display:inline-flex;gap:5px;flex-wrap:wrap;justify-content:center;">

                  <a href="detail.php?id=<?= $row['id_booking'] ?>" class="btn btn-info btn-sm" title="Lihat detail">
                    <i class="bi bi-eye"></i>
                  </a>

                  <?php if ($row['status'] == 'PENDING'): ?>
                    <a href="setujui.php?id=<?= $row['id_booking'] ?>"
                       class="btn btn-success btn-sm"
                       onclick="return confirm('Setujui booking #<?= $row['id_booking'] ?>?')"
                       title="Setujui booking">
                      <i class="bi bi-check-circle"></i>
                    </a>
                    <a href="tolak.php?id=<?= $row['id_booking'] ?>"
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Tolak booking #<?= $row['id_booking'] ?>?')"
                       title="Tolak booking">
                      <i class="bi bi-x-circle"></i>
                    </a>

                  <?php elseif ($bisaPinjam): ?>
                    <!-- TOMBOL PINJAMKAN - hanya muncul jika DISETUJUI + waktu mulai sudah tiba + belum ada peminjaman -->
                    <a href="proses_pinjam.php?id=<?= $row['id_booking'] ?>"
                       class="btn btn-primary btn-sm"
                       style="font-weight:700;box-shadow:0 2px 8px rgba(26,107,58,0.30);"
                       title="Konversi booking ke peminjaman"
                       onclick="return confirm('Pinjamkan alat untuk booking #<?= $row['id_booking'] ?>?\n\n✓ Peminjaman baru akan dibuat\n✓ Alat langsung berstatus DIPINJAM\n\nPastikan alat sudah diserahkan ke peminjam.')">
                      <i class="bi bi-box-arrow-in-right"></i> Pinjamkan
                    </a>

                  <?php elseif ($menunggu): ?>
                    <!-- Disabled - belum waktunya -->
                    <button class="btn btn-outline-secondary btn-sm" disabled
                            style="cursor:not-allowed;opacity:0.5;"
                            title="Aktif mulai <?= $mulai->format('d M Y H:i') ?>">
                      <i class="bi bi-clock"></i> <?= $mulai->format('d M') ?>
                    </button>

                  <?php elseif ($sudahDipinjam && $row['status'] == 'DISETUJUI'): ?>
                    <span style="font-size:11.5px;color:var(--info);padding:4px 8px;">
                      <i class="bi bi-check2-circle"></i> Selesai
                    </span>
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

<!-- Panel info logika expired -->
<div style="margin-top:16px;background:var(--info-light);border:1px solid #bae6fd;border-radius:var(--radius-md);padding:14px 18px;">
  <p style="font-size:12.5px;color:#0369a1;margin:0;font-weight:700;margin-bottom:6px;">
    <i class="bi bi-info-circle"></i> Logika Auto-EXPIRED Booking
  </p>
  <p style="font-size:12px;color:#0369a1;margin:0;line-height:1.8;">
    &bull; Durasi booking <strong>&lt; 2 hari</strong>: expired otomatis saat <strong>waktu selesai</strong> terlewat<br>
    &bull; Durasi booking <strong>&ge; 2 hari</strong>: expired otomatis <strong>2 hari setelah waktu mulai</strong><br>
    &bull; Saat expired: status booking → EXPIRED, alat dikembalikan ke status <em>tersedia</em>
  </p>
</div>


<?php if($totalPages > 1): ?>
  <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px;gap:10px;flex-wrap:wrap;">
    <a class="btn btn-outline-secondary btn-sm <?= $page<=1?'disabled':'' ?>" href="?<?= build_qs(['page'=>max(1,$page-1)]) ?>"><i class="bi bi-arrow-left"></i> Sebelumnya</a>
    <div style="font-size:13px;color:var(--gray-500);">Halaman <?= $page ?> dari <?= $totalPages ?></div>
    <a class="btn btn-outline-secondary btn-sm <?= $page>=$totalPages?'disabled':'' ?>" href="?<?= build_qs(['page'=>min($totalPages,$page+1)]) ?>">Selanjutnya <i class="bi bi-arrow-right"></i></a>
  </div>
<?php endif; ?>

<?php include "../../config/layout_bottom.php"; ?>
