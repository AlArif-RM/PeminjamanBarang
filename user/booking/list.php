<?php
// user/booking/list.php
// Daftar booking milik warga yang sedang login
// Menampilkan status tiap booking: PENDING, DISETUJUI, DITOLAK, atau EXPIRED
require_once "../../config/auth_check.php";
requireRole("USER");

$id_user = $_SESSION["id_user"];
$search  = $_GET["search"] ?? "";
$status  = $_GET["status"] ?? "";

$where  = "WHERE b.id_user=?";
$params = [$id_user];
if ($search) { $where .= " AND b.id_booking LIKE ?"; $params[] = "%$search%"; }
if ($status) { $where .= " AND b.status=?";          $params[] = $status;     }

// Sertakan info apakah sudah ada peminjaman dari booking ini
$sql = "
  SELECT b.*,
    (SELECT COUNT(*) FROM peminjaman p WHERE p.id_booking=b.id_booking) AS sudah_dipinjam
  FROM booking b
  $where
  ORDER BY b.id_booking DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

$now = new DateTime();

function hitungBatasExpiredUser($waktu_mulai, $waktu_selesai) {
    $mulai   = new DateTime($waktu_mulai);
    $selesai = new DateTime($waktu_selesai);
    $durasi  = (int)$mulai->diff($selesai)->days;
    if ($durasi < 2) return clone $selesai;
    $b = clone $mulai;
    $b->modify('+2 days');
    return $b;
}

$pageTitle     = "Booking Saya";
$pageSubtitle  = "Riwayat dan status booking alat";
$topbarActions = '<a href="../alat/list.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Buat Booking</a>';
include "../../config/layout_user_top.php";
?>

<div class="filter-bar">
  <form method="GET">
    <div class="filter-bar-grid">
      <div class="input-group">
        <span class="input-group-text"><i class="bi bi-search"></i></span>
        <input type="text" name="search" class="form-control" placeholder="Cari ID Booking..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <select name="status" class="form-select">
        <option value="">-- Semua Status --</option>
        <?php foreach (['PENDING','DISETUJUI','DITOLAK','DIBATALKAN','EXPIRED'] as $s): ?>
          <option value="<?= $s ?>" <?= $status == $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button>
        <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
      </div>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-body-custom" style="padding:0;">
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID Booking</th>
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
            <tr><td colspan="8">
              <div class="empty-state">
                <span class="empty-state-icon"><i class="bi bi-calendar-x"></i></span>
                <span class="empty-state-text">Belum ada booking</span>
              </div>
            </td></tr>
          <?php endif; ?>

          <?php foreach ($result as $row): ?>
            <?php
              $mulai         = new DateTime($row['waktu_mulai']);
              $batasExpired  = hitungBatasExpiredUser($row['waktu_mulai'], $row['waktu_selesai']);
              $waktuTiba     = ($now >= $mulai);
              $sudahDipinjam = ((int)$row['sudah_dipinjam'] > 0);
              $siapPinjam    = ($row['status'] == 'DISETUJUI') && $waktuTiba && !$sudahDipinjam;
              $menunggu      = ($row['status'] == 'DISETUJUI') && !$waktuTiba && !$sudahDipinjam;
              $sisaExpired   = ($now < $batasExpired && in_array($row['status'], ['PENDING','DISETUJUI']))
                               ? $now->diff($batasExpired) : null;
            ?>
            <tr style="<?= $siapPinjam ? 'background:rgba(22,163,74,0.04);' : '' ?>">
              <td>
                <code style="background:var(--gray-100);padding:2px 8px;border-radius:4px;font-size:12px;">#<?= $row['id_booking'] ?></code>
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
                <div style="font-size:12px;font-weight:600;color:var(--gray-700);">
                  <?= $batasExpired->format('d M Y') ?>
                  <div style="font-size:11px;font-weight:400;color:var(--gray-400);"><?= $batasExpired->format('H:i') ?></div>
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
                <?php if ($siapPinjam): ?>
                  <div style="font-size:10px;color:var(--success);font-weight:700;margin-top:3px;">● Siap diambil</div>
                <?php elseif ($sudahDipinjam && $row['status'] == 'DISETUJUI'): ?>
                  <div style="font-size:10px;color:var(--info);font-weight:700;margin-top:3px;">✓ Sedang dipinjam</div>
                <?php elseif ($menunggu): ?>
                  <div style="font-size:10px;color:var(--warning);font-weight:600;margin-top:3px;">⏳ Menunggu waktu</div>
                <?php endif; ?>
              </td>

              <!-- Aksi -->
              <td style="text-align:center;">
                <div style="display:inline-flex;gap:6px;flex-wrap:wrap;justify-content:center;">
                  <a href="detail.php?id=<?= $row['id_booking'] ?>" class="btn btn-info btn-sm">
                    <i class="bi bi-eye"></i> Detail
                  </a>

                  <?php if ($row['status'] == 'PENDING' || $row['status'] == 'DISETUJUI'): ?>
                    <a href="batal.php?id=<?= $row['id_booking'] ?>"
                       class="btn btn-outline-danger btn-sm"
                       onclick="return confirm('Batalkan booking #<?= $row['id_booking'] ?>?')">
                      <i class="bi bi-x-circle"></i>
                    </a>

                  <?php elseif ($siapPinjam): ?>
                    <!-- Instruksi ke petugas -->
                    <span style="display:inline-flex;align-items:center;gap:5px;background:var(--success-light);color:var(--success);
                                 font-size:11.5px;font-weight:700;padding:5px 10px;border-radius:var(--radius-sm);border:1px solid rgba(22,163,74,0.2);"
                          title="Datang ke petugas untuk mengambil alat">
                      <i class="bi bi-bell-fill"></i> Ambil ke Petugas
                    </span>

                  <?php elseif ($menunggu): ?>
                    <span style="display:inline-flex;align-items:center;gap:5px;background:var(--gray-100);color:var(--gray-500);
                                 font-size:11.5px;font-weight:600;padding:5px 10px;border-radius:var(--radius-sm);">
                      <i class="bi bi-clock"></i> <?= $mulai->format('d M H:i') ?>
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

<!-- Info expired untuk user -->
<div style="margin-top:16px;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius-md);padding:14px 18px;">
  <p style="font-size:12.5px;color:var(--gray-500);margin:0;font-weight:700;margin-bottom:4px;">
    <i class="bi bi-info-circle"></i> Info Expired Booking
  </p>
  <p style="font-size:12px;color:var(--gray-500);margin:0;line-height:1.8;">
    &bull; Booking durasi <strong>&lt; 2 hari</strong>: expired saat <strong>waktu selesai</strong> terlewat<br>
    &bull; Booking durasi <strong>&ge; 2 hari</strong>: expired <strong>2 hari setelah waktu mulai</strong><br>
    &bull; Jika booking Anda sudah <strong>DISETUJUI</strong> dan waktu mulai tiba &rarr; segera datang ke petugas untuk mengambil alat
  </p>
</div>

<?php include "../../config/layout_bottom.php"; ?>
