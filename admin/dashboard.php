<?php
require_once "../config/auth_check.php";
requireRole("ADMIN");

// [OPTIMASI] 8 COUNT terpisah → 2 query dengan subquery + conditional aggregation
// Query 1: semua stats dari berbagai tabel (5 subquery dalam 1 roundtrip)
$statsRow = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM warga)   AS total_warga,
        (SELECT COUNT(*) FROM users)   AS total_akun,
        (SELECT COUNT(*) FROM booking  WHERE status='PENDING') AS total_booking,
        (SELECT COUNT(*) FROM peminjaman WHERE status NOT IN ('SELESAI','DITOLAK','DIBATALKAN')) AS total_pinjam,
        (SELECT COUNT(*) FROM denda    WHERE status='BELUM_LUNAS') AS total_denda
")->fetch(PDO::FETCH_ASSOC);
$totalWarga   = $statsRow['total_warga'];
$totalAkun    = $statsRow['total_akun'];
$totalBooking = $statsRow['total_booking'];
$totalPinjam  = $statsRow['total_pinjam'];
$totalDenda   = $statsRow['total_denda'];

// Query 2: stats alat — total + tersedia + dipinjam dalam 1 query (conditional SUM)
$alatRow = $pdo->query("
    SELECT COUNT(*) AS total,
           SUM(status='tersedia') AS tersedia,
           SUM(status='dipinjam') AS dipinjam
    FROM alat
")->fetch(PDO::FETCH_ASSOC);
$totalAlat         = $alatRow['total'];
$totalAlatTersedia = $alatRow['tersedia'];
$totalAlatDipinjam = $alatRow['dipinjam'];

// Recent bookings
$recentBookings = $pdo->query("
    SELECT b.id_booking, b.status, b.tanggal_booking, u.username
    FROM booking b JOIN users u ON b.id_user=u.id_user
    ORDER BY b.tanggal_booking DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Recent peminjaman
$recentPinjam = $pdo->query("
    SELECT p.id_peminjaman, p.status, p.waktu_pinjam, u.username
    FROM peminjaman p JOIN users u ON p.id_user=u.id_user
    ORDER BY p.id_peminjaman DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle    = "Dashboard Admin";
$pageSubtitle = "Ringkasan data sistem peminjaman desa";
include "../config/layout_admin_top.php";
?>

<style>
.dashboard-hero {
  background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-light) 100%);
  border-radius: var(--radius-lg);
  padding: 28px 32px;
  margin-bottom: 24px;
  color: white;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
}
.dashboard-hero-text h2 { font-size: 22px; font-weight: 800; margin: 0 0 6px; color: white; }
.dashboard-hero-text p { font-size: 13.5px; color: rgba(255,255,255,0.75); margin: 0; }
.quick-stat {
  display: flex; flex-direction: column; align-items: center; justify-content: center;
  background: rgba(255,255,255,0.12); border-radius: var(--radius-md);
  padding: 14px 20px; text-align: center;
  border: 1px solid rgba(255,255,255,0.2); min-width: 110px;
}
.quick-stat-value { font-size: 28px; font-weight: 800; color: white; font-family: 'Fira Code', monospace; line-height: 1; }
.quick-stat-label { font-size: 11px; color: rgba(255,255,255,0.72); font-weight: 600; margin-top: 4px; text-transform: uppercase; letter-spacing: 0.5px; }
.hero-stats { display: flex; gap: 10px; flex-wrap: wrap; }
.progress-bar-wrap { background: var(--gray-100); border-radius: 20px; height: 8px; overflow: hidden; margin-top: 8px; }
.progress-bar-fill { height: 100%; border-radius: 20px; transition: width 0.6s ease; }
.activity-row { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--gray-100); }
.activity-row:last-child { border-bottom: none; }
.activity-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.activity-info { flex: 1; min-width: 0; }
.activity-title { font-size: 13.5px; font-weight: 600; color: var(--dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.activity-sub { font-size: 12px; color: var(--gray-500); }
</style>

<!-- Hero -->
<div class="dashboard-hero">
  <div class="dashboard-hero-text">
    <h2>Selamat datang, <?= htmlspecialchars($_SESSION['username']) ?>! 👋</h2>
    <p><?= date('l, d F Y') ?> · Panel Administrator SiPinjam Desa</p>
  </div>
  <div class="hero-stats">
    <div class="quick-stat">
      <div class="quick-stat-value"><?= $totalBooking ?></div>
      <div class="quick-stat-label">Pending</div>
    </div>
    <div class="quick-stat">
      <div class="quick-stat-value"><?= $totalPinjam ?></div>
      <div class="quick-stat-label">Dipinjam</div>
    </div>
    <div class="quick-stat">
      <div class="quick-stat-value"><?= $totalDenda ?></div>
      <div class="quick-stat-label">Denda</div>
    </div>
  </div>
</div>

<!-- Stat Cards Row 1 -->
<div class="grid grid-4" style="margin-bottom:20px;">
  <a href="warga/list.php" class="stat-card" style="text-decoration:none;color:inherit;">
    <div class="stat-card-icon green"><i class="bi bi-people-fill"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label">Total Warga</div>
      <div class="stat-card-value"><?= number_format($totalWarga) ?></div>
      <div class="stat-card-desc">Data warga terdaftar</div>
    </div>
  </a>
  <a href="alat/list.php" class="stat-card" style="text-decoration:none;color:inherit;">
    <div class="stat-card-icon blue"><i class="bi bi-box-seam-fill"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label">Total Alat</div>
      <div class="stat-card-value"><?= number_format($totalAlat) ?></div>
      <div class="stat-card-desc"><?= $totalAlatTersedia ?> tersedia · <?= $totalAlatDipinjam ?> dipinjam</div>
      <div class="progress-bar-wrap">
        <div class="progress-bar-fill" style="width:<?= $totalAlat > 0 ? round(($totalAlatDipinjam/$totalAlat)*100) : 0 ?>%;background:var(--info);"></div>
      </div>
    </div>
  </a>
  <a href="akun/list.php" class="stat-card" style="text-decoration:none;color:inherit;">
    <div class="stat-card-icon purple"><i class="bi bi-person-gear"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label">Total Akun</div>
      <div class="stat-card-value"><?= number_format($totalAkun) ?></div>
      <div class="stat-card-desc">Pengguna terdaftar</div>
    </div>
  </a>
  <div class="stat-card">
    <div class="stat-card-icon amber"><i class="bi bi-hourglass-split"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label">Booking Pending</div>
      <div class="stat-card-value"><?= number_format($totalBooking) ?></div>
      <div class="stat-card-desc">Menunggu persetujuan</div>
    </div>
  </div>
</div>

<!-- Stat Cards Row 2 -->
<div class="grid grid-2" style="margin-bottom:24px;">
  <div class="stat-card" style="background:linear-gradient(135deg,var(--primary) 0%,var(--primary-light) 100%);border:none;">
    <div class="stat-card-icon" style="background:rgba(255,255,255,0.2);color:white;"><i class="bi bi-arrow-left-right"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label" style="color:rgba(255,255,255,0.75);">Peminjaman Aktif</div>
      <div class="stat-card-value" style="color:white;"><?= number_format($totalPinjam) ?></div>
      <div class="stat-card-desc" style="color:rgba(255,255,255,0.65);">Sedang berlangsung</div>
    </div>
  </div>
  <div class="stat-card" style="background:linear-gradient(135deg,#dc2626 0%,#ef4444 100%);border:none;">
    <div class="stat-card-icon" style="background:rgba(255,255,255,0.2);color:white;"><i class="bi bi-exclamation-triangle-fill"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label" style="color:rgba(255,255,255,0.75);">Denda Belum Lunas</div>
      <div class="stat-card-value" style="color:white;"><?= number_format($totalDenda) ?></div>
      <div class="stat-card-desc" style="color:rgba(255,255,255,0.65);">Perlu perhatian</div>
    </div>
  </div>
</div>

<!-- Recent Activities -->
<div class="grid grid-2" style="margin-bottom:24px;">
  <div class="card">
    <div class="card-header-custom" style="padding-bottom:14px;">
      <div><h3 class="card-title-custom">Booking Terbaru</h3><p class="card-subtitle-custom">5 booking terakhir</p></div>
      <a href="../logs/log_booking.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
    </div>
    <div class="card-body-custom" style="padding-top:0;">
      <?php if(empty($recentBookings)): ?>
        <div class="empty-state" style="padding:30px;"><span class="empty-state-icon">📅</span><p class="empty-state-text">Belum ada data booking</p></div>
      <?php else: ?>
        <?php foreach($recentBookings as $bk): 
          $dotColor = $bk['status']=='PENDING'?'#f59e0b':($bk['status']=='DISETUJUI'?'#16a34a':($bk['status']=='DITOLAK'?'#dc2626':'#6b7280'));
          $badgeClass = $bk['status']=='PENDING'?'warning':($bk['status']=='DISETUJUI'?'success':($bk['status']=='DITOLAK'?'danger':'gray'));
        ?>
          <div class="activity-row">
            <div class="activity-dot" style="background:<?= $dotColor ?>;"></div>
            <div class="activity-info">
              <div class="activity-title"><?= htmlspecialchars($bk['username']) ?> &mdash; #<?= $bk['id_booking'] ?></div>
              <div class="activity-sub"><?= $bk['tanggal_booking'] ?? '-' ?></div>
            </div>
            <span class="badge badge-<?= $badgeClass ?>"><?= $bk['status'] ?></span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header-custom" style="padding-bottom:14px;">
      <div><h3 class="card-title-custom">Peminjaman Terbaru</h3><p class="card-subtitle-custom">5 peminjaman terakhir</p></div>
      <a href="../logs/log_peminjaman.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
    </div>
    <div class="card-body-custom" style="padding-top:0;">
      <?php if(empty($recentPinjam)): ?>
        <div class="empty-state" style="padding:30px;"><span class="empty-state-icon">📦</span><p class="empty-state-text">Belum ada data peminjaman</p></div>
      <?php else: ?>
        <?php foreach($recentPinjam as $pm):
          $dotColor = $pm['status']=='DIPINJAM'?'#0284c7':($pm['status']=='SELESAI'?'#16a34a':($pm['status']=='DITOLAK'?'#dc2626':'#f59e0b'));
          $badgeClass = $pm['status']=='DIPINJAM'?'info':($pm['status']=='SELESAI'?'success':($pm['status']=='DITOLAK'?'danger':'warning'));
        ?>
          <div class="activity-row">
            <div class="activity-dot" style="background:<?= $dotColor ?>;"></div>
            <div class="activity-info">
              <div class="activity-title"><?= htmlspecialchars($pm['username']) ?> &mdash; #<?= $pm['id_peminjaman'] ?></div>
              <div class="activity-sub"><?= $pm['waktu_pinjam'] ?? '-' ?></div>
            </div>
            <span class="badge badge-<?= $badgeClass ?>"><?= $pm['status'] ?></span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Quick Access -->
<div class="card">
  <div class="card-header-custom">
    <div><h3 class="card-title-custom">Akses Cepat</h3><p class="card-subtitle-custom">Navigasi ke halaman yang sering digunakan</p></div>
  </div>
  <div class="card-body-custom">
    <div class="grid grid-4">
      <a href="warga/list.php" class="stat-card" style="flex-direction:column;align-items:center;padding:24px 16px;gap:12px;text-decoration:none;color:inherit;">
        <div class="stat-card-icon green" style="width:56px;height:56px;font-size:26px;"><i class="bi bi-people-fill"></i></div>
        <div style="text-align:center;"><div style="font-weight:700;font-size:14px;color:var(--dark);">Data Warga</div><div style="font-size:12px;color:var(--gray-500);margin-top:3px;">Kelola data warga desa</div></div>
      </a>
      <a href="alat/list.php" class="stat-card" style="flex-direction:column;align-items:center;padding:24px 16px;gap:12px;text-decoration:none;color:inherit;">
        <div class="stat-card-icon blue" style="width:56px;height:56px;font-size:26px;"><i class="bi bi-box-seam-fill"></i></div>
        <div style="text-align:center;"><div style="font-weight:700;font-size:14px;color:var(--dark);">Inventaris Alat</div><div style="font-size:12px;color:var(--gray-500);margin-top:3px;">Kelola alat desa</div></div>
      </a>
      <a href="akun/list.php" class="stat-card" style="flex-direction:column;align-items:center;padding:24px 16px;gap:12px;text-decoration:none;color:inherit;">
        <div class="stat-card-icon purple" style="width:56px;height:56px;font-size:26px;"><i class="bi bi-person-gear"></i></div>
        <div style="text-align:center;"><div style="font-weight:700;font-size:14px;color:var(--dark);">Manajemen Akun</div><div style="font-size:12px;color:var(--gray-500);margin-top:3px;">Kelola pengguna sistem</div></div>
      </a>
      <a href="../logs/log_denda.php" class="stat-card" style="flex-direction:column;align-items:center;padding:24px 16px;gap:12px;text-decoration:none;color:inherit;">
        <div class="stat-card-icon red" style="width:56px;height:56px;font-size:26px;"><i class="bi bi-receipt"></i></div>
        <div style="text-align:center;"><div style="font-weight:700;font-size:14px;color:var(--dark);">Log Denda</div><div style="font-size:12px;color:var(--gray-500);margin-top:3px;">Pantau pembayaran denda</div></div>
      </a>
    </div>
  </div>
</div>

<?php include "../config/layout_bottom.php"; ?>
