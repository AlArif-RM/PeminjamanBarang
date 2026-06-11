<?php
// user/dashboard.php
// Dashboard utama warga – menampilkan ringkasan booking, peminjaman, dan denda milik sendiri
require_once "../config/auth_check.php";
requireRole("USER");
require_once "../config/cek_akun_aktif.php";

$id_user    = $_SESSION["id_user"];
$statusAkun = cekStatusAkun($pdo, $id_user);

$stmtB = $pdo->prepare("SELECT COUNT(*) FROM booking WHERE id_user=? AND status NOT IN ('DIBATALKAN','EXPIRED','DITOLAK','SELESAI')");
$stmtB->execute([$id_user]); $totalBooking = $stmtB->fetchColumn();

$stmtP = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_user=? AND status NOT IN ('SELESAI','DITOLAK','DIBATALKAN')");
$stmtP->execute([$id_user]); $totalPinjam = $stmtP->fetchColumn();

$stmtD = $pdo->prepare("SELECT COUNT(*) FROM denda d JOIN detail_peminjaman dp ON d.id_detail=dp.id_detail JOIN peminjaman p ON dp.id_peminjaman=p.id_peminjaman WHERE p.id_user=? AND d.status='BELUM_LUNAS'");
$stmtD->execute([$id_user]); $totalDenda = $stmtD->fetchColumn();

// Recent booking
$recentBook = $pdo->prepare("SELECT b.id_booking, b.status, b.tanggal_booking FROM booking b WHERE b.id_user=? ORDER BY b.id_booking DESC LIMIT 4");
$recentBook->execute([$id_user]);
$recentBookings = $recentBook->fetchAll(PDO::FETCH_ASSOC);

// Recent peminjaman
$recentPinj = $pdo->prepare("SELECT p.id_peminjaman, p.status, p.waktu_pinjam FROM peminjaman p WHERE p.id_user=? ORDER BY p.id_peminjaman DESC LIMIT 4");
$recentPinj->execute([$id_user]);
$recentPinjamans = $recentPinj->fetchAll(PDO::FETCH_ASSOC);

$pageTitle    = "Beranda";
$pageSubtitle = "Selamat datang, " . htmlspecialchars($_SESSION["username"]) . "!";
include "../config/layout_user_top.php";
?>

<style>
.hero-user {
  background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 60%, var(--primary-light) 100%);
  border-radius: var(--radius-xl);
  padding: 30px 32px;
  margin-bottom: 22px;
  position: relative;
  overflow: hidden;
  animation: fadeInUp 0.4s ease both;
}
.hero-user::before {
  content: '';
  position: absolute;
  width: 300px; height: 300px;
  border-radius: 50%;
  background: rgba(255,255,255,0.06);
  top: -100px; right: -80px;
}
.hero-user::after {
  content: '';
  position: absolute;
  width: 180px; height: 180px;
  border-radius: 50%;
  background: rgba(255,255,255,0.04);
  bottom: -60px; right: 100px;
}
.hero-user-title {
  font-size: 20px;
  font-weight: 800;
  color: white;
  margin: 0 0 5px;
  letter-spacing: -0.3px;
  position: relative;
}
.hero-user-sub {
  font-size: 13px;
  color: rgba(255,255,255,0.68);
  margin: 0;
  position: relative;
}
.hero-user-pills {
  display: flex;
  gap: 8px;
  margin-top: 18px;
  flex-wrap: wrap;
  position: relative;
}
.hero-pill {
  background: rgba(255,255,255,0.13);
  border: 1px solid rgba(255,255,255,0.2);
  border-radius: 99px;
  padding: 6px 14px;
  font-size: 12.5px;
  font-weight: 600;
  color: white;
  display: flex;
  align-items: center;
  gap: 6px;
}

/* Menu Layanan — default grid desktop */
.menu-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
}
.menu-item {
  background: var(--white);
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-lg);
  padding: 22px 16px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  text-decoration: none;
  color: inherit;
  transition: all var(--transition);
  box-shadow: var(--shadow-xs);
  animation: fadeInUp 0.35s ease both;
}
.menu-item:hover {
  box-shadow: var(--shadow-md);
  transform: translateY(-3px);
  border-color: var(--primary);
  color: inherit;
}
.menu-item.locked {
  opacity: 0.42;
  cursor: not-allowed;
  pointer-events: none;
}
.menu-icon {
  width: 52px; height: 52px;
  border-radius: var(--radius-md);
  display: flex; align-items: center; justify-content: center;
  font-size: 24px;
}
.menu-name { font-size: 13px; font-weight: 700; color: var(--dark); }
.menu-sub  { font-size: 11px; color: var(--gray-500); }

/* ── Mobile: horizontal scroll ── */
@media (max-width: 640px) {
  .menu-scroll-wrapper {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    margin: 0 -16px;           /* bleed ke edge card */
    padding: 0 16px 8px;       /* space + scroll indicator */
    scrollbar-width: none;
  }
  .menu-scroll-wrapper::-webkit-scrollbar { display: none; }

  .menu-grid {
    display: flex;             /* flex row alih-alih grid */
    flex-wrap: nowrap;
    gap: 12px;
    width: max-content;        /* penting: biar bisa scroll */
  }

  .menu-item {
    width: 120px;
    flex-shrink: 0;
    padding: 18px 12px;
  }

  .menu-icon {
    width: 46px; height: 46px;
    font-size: 21px;
  }
  .menu-name { font-size: 12px; }
  .menu-sub  { font-size: 10.5px; }
}

@media (max-width: 480px) {
  .menu-item { width: 108px; padding: 16px 10px; }
  .menu-icon { width: 42px; height: 42px; font-size: 19px; }
}

.activity-list { display: flex; flex-direction: column; }
.activity-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 24px;
  border-bottom: 1px solid var(--gray-100);
  transition: background var(--transition-fast);
}
.activity-item:last-child { border-bottom: none; }
.activity-item:hover { background: var(--gray-50); }
.activity-dot {
  width: 9px; height: 9px;
  border-radius: 50%;
  flex-shrink: 0;
}
.activity-body { flex: 1; min-width: 0; }
.activity-title { font-size: 13px; font-weight: 600; color: var(--dark); }
.activity-sub   { font-size: 11.5px; color: var(--gray-500); margin-top: 1px; }
</style>

<?php if(!$statusAkun['aktif']): ?>
  <div class="alert alert-danger" data-auto-close style="border-left:4px solid var(--danger);">
    <span class="alert-icon"><i class="bi bi-ban"></i></span>
    <div>
      <strong>Akun Anda Diblokir</strong><br>
      <span style="font-size:13px;"><?= $statusAkun['alasan'] ?></span><br>
      <a href="denda/list.php" style="color:var(--danger);font-weight:700;font-size:13px;margin-top:4px;display:inline-block;">Lihat tagihan denda →</a>
    </div>
  </div>
<?php elseif($totalDenda > 0): ?>
  <div class="alert alert-warning" data-auto-close>
    <span class="alert-icon"><i class="bi bi-exclamation-triangle-fill"></i></span>
    <span>Anda memiliki <strong><?= $totalDenda ?> tagihan denda</strong> yang belum lunas. <a href="denda/list.php" style="color:inherit;font-weight:700;">Bayar sekarang →</a></span>
  </div>
<?php endif; ?>

<!-- Hero Banner -->
<div class="hero-user">
  <h2 class="hero-user-title">Halo, <?= htmlspecialchars($_SESSION["username"]) ?>! 👋</h2>
  <p class="hero-user-sub"><?= date('l, d F Y') ?> — Portal Warga SiPinjam Desa</p>
  <div class="hero-user-pills">
    <div class="hero-pill"><i class="bi bi-calendar-check"></i> <?= $totalBooking ?> Booking Aktif</div>
    <div class="hero-pill"><i class="bi bi-arrow-left-right"></i> <?= $totalPinjam ?> Peminjaman</div>
    <?php if($totalDenda > 0): ?>
    <div class="hero-pill" style="background:rgba(239,68,68,0.22);border-color:rgba(239,68,68,0.3);"><i class="bi bi-receipt"></i> <?= $totalDenda ?> Denda</div>
    <?php endif; ?>
  </div>
</div>

<!-- Stat Cards -->
<div class="grid grid-3" style="margin-bottom:22px;">
  <div class="stat-card">
    <div class="stat-card-icon green"><i class="bi bi-calendar2-check"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label">Booking Aktif</div>
      <div class="stat-card-value"><?= $totalBooking ?></div>
      <div class="stat-card-desc">Pending &amp; disetujui</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-card-icon blue"><i class="bi bi-arrow-left-right"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label">Peminjaman Aktif</div>
      <div class="stat-card-value"><?= $totalPinjam ?></div>
      <div class="stat-card-desc">Sedang berlangsung</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-card-icon red"><i class="bi bi-receipt"></i></div>
    <div class="stat-card-info">
      <div class="stat-card-label">Tagihan Denda</div>
      <div class="stat-card-value"><?= $totalDenda ?></div>
      <div class="stat-card-desc">Belum lunas</div>
    </div>
  </div>
</div>

<!-- Menu Layanan -->
<div class="card" style="margin-bottom:22px;">
  <div class="card-header-custom">
    <div><h3 class="card-title-custom">Menu Layanan</h3><p class="card-subtitle-custom">Akses layanan peminjaman alat desa</p></div>
  </div>
  <div class="card-body-custom">
    <div class="menu-scroll-wrapper">
      <div class="menu-grid">
        <a href="alat/list.php" class="menu-item">
          <div class="menu-icon" style="background:var(--info-light);color:var(--info);"><i class="bi bi-box-seam"></i></div>
          <div><div class="menu-name">Katalog Alat</div><div class="menu-sub">Lihat tersedia</div></div>
        </a>
        <a href="booking/list.php" class="menu-item">
          <div class="menu-icon" style="background:var(--warning-light);color:var(--warning);"><i class="bi bi-calendar2-check"></i></div>
          <div><div class="menu-name">Booking Saya</div><div class="menu-sub">Status &amp; riwayat</div></div>
        </a>
        <a href="peminjaman/list.php" class="menu-item">
          <div class="menu-icon" style="background:var(--purple-light);color:var(--purple);"><i class="bi bi-arrow-left-right"></i></div>
          <div><div class="menu-name">Peminjaman</div><div class="menu-sub">Status pinjaman</div></div>
        </a>
        <a href="denda/list.php" class="menu-item">
          <div class="menu-icon" style="background:var(--danger-light);color:var(--danger);"><i class="bi bi-receipt"></i></div>
          <div><div class="menu-name">Tagihan Denda</div><div class="menu-sub">Cek &amp; bayar</div></div>
        </a>
        <a href="profil.php" class="menu-item">
          <div class="menu-icon" style="background:var(--cyan-light);color:var(--cyan);"><i class="bi bi-person-circle"></i></div>
          <div><div class="menu-name">Profil Saya</div><div class="menu-sub">Edit akun</div></div>
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Recent Activity -->
<div class="grid grid-2">
  <div class="card">
    <div class="card-header-custom" style="padding-bottom:12px;">
      <div><h3 class="card-title-custom">Booking Terbaru</h3><p class="card-subtitle-custom">Aktivitas booking saya</p></div>
      <a href="booking/list.php" class="btn btn-sm btn-outline-primary">Semua</a>
    </div>
    <div class="activity-list" style="margin-top:8px;">
      <?php if(empty($recentBookings)): ?>
        <div class="empty-state" style="padding:30px;"><span class="empty-state-icon">📅</span><p class="empty-state-text">Belum ada booking</p></div>
      <?php else: ?>
        <?php foreach($recentBookings as $b):
          $dc = $b['status']=='PENDING'?'#f59e0b':($b['status']=='DISETUJUI'?'#16a34a':($b['status']=='DITOLAK'||$b['status']=='DIBATALKAN'?'#ef4444':'#9ca3af'));
          $bc = $b['status']=='PENDING'?'warning':($b['status']=='DISETUJUI'?'success':($b['status']=='DITOLAK'||$b['status']=='DIBATALKAN'?'danger':'gray'));
        ?>
        <div class="activity-item">
          <div class="activity-dot" style="background:<?=$dc?>;"></div>
          <div class="activity-body">
            <div class="activity-title">Booking #<?=$b['id_booking']?></div>
            <div class="activity-sub"><?=$b['tanggal_booking']??'-'?></div>
          </div>
          <span class="badge badge-<?=$bc?>"><?=$b['status']?></span>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header-custom" style="padding-bottom:12px;">
      <div><h3 class="card-title-custom">Peminjaman Terbaru</h3><p class="card-subtitle-custom">Aktivitas pinjam saya</p></div>
      <a href="peminjaman/list.php" class="btn btn-sm btn-outline-primary">Semua</a>
    </div>
    <div class="activity-list" style="margin-top:8px;">
      <?php if(empty($recentPinjamans)): ?>
        <div class="empty-state" style="padding:30px;"><span class="empty-state-icon">📦</span><p class="empty-state-text">Belum ada peminjaman</p></div>
      <?php else: ?>
        <?php foreach($recentPinjamans as $p):
          $dc = $p['status']=='DIPINJAM'?'#3b82f6':($p['status']=='SELESAI'?'#16a34a':($p['status']=='DITOLAK'||$p['status']=='DIBATALKAN'?'#ef4444':'#f59e0b'));
          $bc = $p['status']=='DIPINJAM'?'info':($p['status']=='SELESAI'?'success':($p['status']=='DITOLAK'||$p['status']=='DIBATALKAN'?'danger':'warning'));
        ?>
        <div class="activity-item">
          <div class="activity-dot" style="background:<?=$dc?>;"></div>
          <div class="activity-body">
            <div class="activity-title">Peminjaman #<?=$p['id_peminjaman']?></div>
            <div class="activity-sub"><?=date('d M Y H:i', strtotime($p['waktu_pinjam']))?></div>
          </div>
          <span class="badge badge-<?=$bc?>"><?=$p['status']?></span>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include "../config/layout_bottom.php"; ?>
