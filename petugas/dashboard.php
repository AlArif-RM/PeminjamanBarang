<?php
// petugas/dashboard.php
// Dashboard utama petugas – menampilkan statistik booking, peminjaman, dan denda aktif
// Hanya bisa diakses oleh role PETUGAS
require_once "../config/auth_check.php";
requireRole("PETUGAS");

// PERBAIKAN: 6 query COUNT terpisah → 1 query conditional aggregation
$statsRow = $pdo->query("
    SELECT
        SUM(status='PENDING')                           AS pending_booking,
        SUM(status='DISETUJUI')                         AS approved_booking,
        0                                               AS pending_pinjam_placeholder
    FROM booking
")->fetch(PDO::FETCH_ASSOC);

// Gabungkan stats peminjaman + denda dalam 1 query lagi (tabel berbeda, tidak bisa 1 query)
$pinjamRow = $pdo->query("
    SELECT
        SUM(status='DISETUJUI')                                          AS pending_pinjam,
        SUM(status='DIPINJAM')                                           AS dipinjam,
        SUM(status='MENUNGGU_KONFIRMASI_KEMBALI')                        AS menunggu_kembali
    FROM peminjaman
")->fetch(PDO::FETCH_ASSOC);

$dendaBelumLunas = $pdo->query("SELECT COUNT(*) FROM denda WHERE status='BELUM_LUNAS'")->fetchColumn();

$pendingBooking  = (int)$statsRow['pending_booking'];
$approvedBooking = (int)$statsRow['approved_booking'];
$pendingPinjam   = (int)$pinjamRow['pending_pinjam'];
$dipinjam        = (int)$pinjamRow['dipinjam'];
$menungguKembali = (int)$pinjamRow['menunggu_kembali'];

// Recent booking
$recentBook = $pdo->query("
    SELECT b.id_booking, b.status, b.tanggal_booking, u.username
    FROM booking b JOIN users u ON b.id_user=u.id_user
    ORDER BY b.id_booking DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle    = "Dashboard Petugas";
$pageSubtitle = "Kelola operasional peminjaman alat desa";
include "../config/layout_petugas_top.php";
?>

<style>
.hero-petugas {
  background: linear-gradient(135deg, #1e3a5f 0%, #1e40af 60%, #3b82f6 100%);
  border-radius: var(--radius-xl);
  padding: 28px 32px;
  margin-bottom: 22px;
  position: relative;
  overflow: hidden;
}
.hero-petugas::before {
  content: '';
  position: absolute;
  width: 250px; height: 250px;
  border-radius: 50%;
  background: rgba(255,255,255,0.05);
  top: -80px; right: -50px;
}
.urgent-card {
  background: linear-gradient(135deg, #7c2d12, #dc2626);
  border-radius: var(--radius-lg);
  padding: 18px 22px;
  color: white;
  border: none;
  
}
.urgent-card .stat-card-label { color: rgba(255,255,255,0.7); }
.urgent-card .stat-card-value { color: white; }
.urgent-card .stat-card-desc  { color: rgba(255,255,255,0.6); }

.action-card {
  background: var(--white);
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-lg);
  padding: 22px 18px;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 10px;
  text-decoration: none;
  color: inherit;
  transition: all var(--transition);
  box-shadow: var(--shadow-xs);
}
.action-card:hover {
  box-shadow: var(--shadow-md);
  transform: translateY(-3px);
  border-color: var(--gray-300);
  color: inherit;
}
.action-card-icon {
  width: 52px; height: 52px;
  border-radius: var(--radius-md);
  display: flex; align-items: center; justify-content: center;
  font-size: 24px;
}
</style>

<!-- Hero -->
<div class="hero-petugas">
  <div style="position:relative;">
    <h2 style="font-size:20px;font-weight:800;color:white;margin:0 0 5px;letter-spacing:-0.3px;">Halo, <?= htmlspecialchars($_SESSION['username']) ?>! 🔑</h2>
    <p style="font-size:13px;color:rgba(255,255,255,0.65);margin:0;"><?= date('l, d F Y') ?> — Panel Petugas SiPinjam Desa</p>
    <div style="display:flex;gap:8px;margin-top:16px;flex-wrap:wrap;">
      <?php if($pendingBooking > 0): ?>
      <div style="background:rgba(245,158,11,0.2);border:1px solid rgba(245,158,11,0.35);border-radius:99px;padding:6px 14px;font-size:12.5px;font-weight:600;color:#fcd34d;display:flex;align-items:center;gap:6px;">
        <span style="width:7px;height:7px;border-radius:50%;background:#fcd34d;animation:pulse-dot 1.6s ease-in-out infinite;"></span>
        <?= $pendingBooking ?> Booking Pending
      </div>
      <?php endif; ?>
      <?php if($menungguKembali > 0): ?>
      <div style="background:rgba(239,68,68,0.2);border:1px solid rgba(239,68,68,0.35);border-radius:99px;padding:6px 14px;font-size:12.5px;font-weight:600;color:#fca5a5;display:flex;align-items:center;gap:6px;">
        <i class="bi bi-arrow-return-left"></i>
        <?= $menungguKembali ?> Menunggu Konfirmasi
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Stat Cards -->
<div class="grid grid-3" style="margin-bottom:20px;">
  <a href="booking/list.php" class="stat-card" style="text-decoration:none;color:inherit;">
    <div class="stat-card-icon amber"><i class="bi bi-hourglass-split"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label">Booking Pending</div>
      <div class="stat-card-value"><?= $pendingBooking ?></div>
      <div class="stat-card-desc">Menunggu persetujuan</div>
    </div>
  </a>
  <a href="peminjaman/list.php" class="stat-card" style="text-decoration:none;color:inherit;">
    <div class="stat-card-icon blue"><i class="bi bi-box-arrow-in-right"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label">Siap Diserahkan</div>
      <div class="stat-card-value"><?= $pendingPinjam ?></div>
      <div class="stat-card-desc">Disetujui, belum diserahkan</div>
    </div>
  </a>
  <a href="peminjaman/pengembalian_alat.php" class="stat-card" style="text-decoration:none;color:inherit;">
    <div class="stat-card-icon cyan"><i class="bi bi-arrow-return-left"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label">Menunggu Kembali</div>
      <div class="stat-card-value"><?= $menungguKembali ?></div>
      <div class="stat-card-desc">Konfirmasi pengembalian</div>
    </div>
  </a>
</div>

<div class="grid grid-2" style="margin-bottom:22px;">
  <div class="stat-card" style="background:linear-gradient(135deg,var(--primary),var(--primary-light));border:none;">
    <div class="stat-card-icon" style="background:rgba(255,255,255,0.2);color:white;"><i class="bi bi-arrow-left-right"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label" style="color:rgba(255,255,255,0.7);">Sedang Dipinjam</div>
      <div class="stat-card-value" style="color:white;"><?= $dipinjam ?></div>
      <div class="stat-card-desc" style="color:rgba(255,255,255,0.6);">Alat aktif diluar</div>
    </div>
  </div>
  <a href="denda/list.php" class="stat-card urgent-card" style="text-decoration:none;">
    <div class="stat-card-icon" style="background:rgba(255,255,255,0.2);color:white;"><i class="bi bi-exclamation-triangle-fill"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label">Denda Belum Lunas</div>
      <div class="stat-card-value"><?= $dendaBelumLunas ?></div>
      <div class="stat-card-desc">Perlu konfirmasi bayar</div>
    </div>
  </a>
</div>

<!-- Quick Access -->
<div class="grid grid-2" style="margin-bottom:22px;">
  <div class="card">
    <div class="card-header-custom"><div><h3 class="card-title-custom">Aksi Cepat</h3><p class="card-subtitle-custom">Operasional harian petugas</p></div></div>
    <div class="card-body-custom">
      <div class="grid grid-2">
        <a href="booking/list.php" class="action-card">
          <div class="action-card-icon" style="background:var(--warning-light);color:var(--warning);"><i class="bi bi-calendar-check-fill"></i></div>
          <div style="font-size:13px;font-weight:700;">Booking</div>
          <div style="font-size:11.5px;color:var(--gray-500);">Setujui / Tolak</div>
        </a>
        <a href="peminjaman/list.php" class="action-card">
          <div class="action-card-icon" style="background:var(--info-light);color:var(--info);"><i class="bi bi-box-arrow-in-right"></i></div>
          <div style="font-size:13px;font-weight:700;">Peminjaman</div>
          <div style="font-size:11.5px;color:var(--gray-500);">Approve &amp; Serah</div>
        </a>
        <a href="peminjaman/pengembalian_alat.php" class="action-card">
          <div class="action-card-icon" style="background:var(--primary-pale);color:var(--primary);"><i class="bi bi-box-arrow-left"></i></div>
          <div style="font-size:13px;font-weight:700;">Pengembalian</div>
          <div style="font-size:11.5px;color:var(--gray-500);">Konfirmasi kembali</div>
        </a>
        <a href="denda/list.php" class="action-card">
          <div class="action-card-icon" style="background:var(--danger-light);color:var(--danger);"><i class="bi bi-receipt"></i></div>
          <div style="font-size:13px;font-weight:700;">Denda</div>
          <div style="font-size:11.5px;color:var(--gray-500);">Pembayaran</div>
        </a>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header-custom" style="padding-bottom:12px;">
      <div><h3 class="card-title-custom">Booking Terbaru</h3><p class="card-subtitle-custom">5 booking terakhir masuk</p></div>
      <a href="booking/list.php" class="btn btn-sm btn-outline-primary">Semua</a>
    </div>
    <?php foreach($recentBook as $b):
      $dc = $b['status']=='PENDING'?'#f59e0b':($b['status']=='DISETUJUI'?'#16a34a':($b['status']=='DITOLAK'||$b['status']=='DIBATALKAN'?'#ef4444':'#9ca3af'));
      $bc = $b['status']=='PENDING'?'warning':($b['status']=='DISETUJUI'?'success':($b['status']=='DITOLAK'||$b['status']=='DIBATALKAN'?'danger':'gray'));
    ?>
    <div style="display:flex;align-items:center;gap:12px;padding:10px 24px;border-bottom:1px solid var(--gray-100);transition:background var(--transition-fast);" onmouseover="this.style.background='var(--gray-50)'" onmouseout="this.style.background=''">
      <div style="width:9px;height:9px;border-radius:50%;background:<?=$dc?>;flex-shrink:0;"></div>
      <div style="flex:1;min-width:0;">
        <div style="font-size:13px;font-weight:600;color:var(--dark);"><?= htmlspecialchars($b['username']) ?> — #<?=$b['id_booking']?></div>
        <div style="font-size:11.5px;color:var(--gray-500);"><?=$b['tanggal_booking']??'-'?></div>
      </div>
      <span class="badge badge-<?=$bc?>"><?=$b['status']?></span>
    </div>
    <?php endforeach; ?>
    <?php if(empty($recentBook)): ?>
      <div class="empty-state" style="padding:24px;"><span class="empty-state-icon">📅</span><p class="empty-state-text">Belum ada booking</p></div>
    <?php endif; ?>
  </div>
</div>

<?php include "../config/layout_bottom.php"; ?>
