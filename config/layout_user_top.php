<?php
// config/layout_user_top.php — OPTIMIZED v2
ob_start();
header("Cache-Control: no-store, no-cache, must-revalidate");

$current = basename($_SERVER['PHP_SELF']);
$dir     = basename(dirname($_SERVER['PHP_SELF']));
$path    = $_SERVER['PHP_SELF'];
$userPos = strpos($path, '/user/');
if ($userPos !== false) {
    $subpath = substr($path, $userPos + 6);
    $depth   = substr_count($subpath, '/');
    $base    = str_repeat('../', $depth + 1);
} else {
    $segments = array_values(array_filter(explode('/', trim($path, '/'))));
    $depth    = max(0, count($segments) - 1);
    $base     = str_repeat('../', $depth);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<meta name="mobile-web-app-capable" content="yes">
<title><?= htmlspecialchars($pageTitle ?? 'Beranda') ?> – Warga | SiPinjam Desa</title>
<link rel="preload" href="<?= $base ?>assets/css/theme.css" as="style">
<link rel="preload" href="<?= $base ?>assets/css/bootstrap-icons-offline.css" as="style">
<link rel="stylesheet" href="<?= $base ?>assets/css/bootstrap-icons-offline.css">
<link rel="stylesheet" href="<?= $base ?>assets/css/theme.css">
<?= $extraHead ?? '' ?>
</head>
<body>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="app-wrapper">
<aside class="sidebar" id="sidebar">
  <a href="<?= $base ?>user/dashboard.php" class="sidebar-brand">
    <div class="sidebar-brand-icon">🏛️</div>
    <div class="sidebar-brand-text">
      <span class="sidebar-brand-name">SiPinjam Desa</span>
      <span class="sidebar-brand-sub">Portal Warga</span>
    </div>
  </a>
  <nav class="sidebar-nav">
    <div class="sidebar-section-label">Menu</div>
    <a href="<?= $base ?>user/dashboard.php" class="sidebar-item <?= $current=='dashboard.php'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-house-fill"></i></div>Beranda
    </a>
    <a href="<?= $base ?>user/alat/list.php" class="sidebar-item <?= $dir=='alat'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-tools"></i></div>Katalog Alat
    </a>
    <a href="<?= $base ?>user/keranjang/index.php" class="sidebar-item <?= $dir=='keranjang'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-cart3"></i></div>Keranjang
    </a>
    <div class="sidebar-section-label">Transaksi Saya</div>
    <a href="<?= $base ?>user/booking/list.php" class="sidebar-item <?= $dir=='booking'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-calendar-check"></i></div>Booking Saya
    </a>
    <a href="<?= $base ?>user/peminjaman/list.php" class="sidebar-item <?= $dir=='peminjaman'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-arrow-left-right"></i></div>Peminjaman Saya
    </a>
    <a href="<?= $base ?>user/denda/list.php" class="sidebar-item <?= $dir=='denda'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-receipt"></i></div>Denda Saya
    </a>
    <div class="sidebar-section-label">Akun</div>
    <a href="<?= $base ?>user/profil.php" class="sidebar-item <?= $current=='profil.php'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-person-circle"></i></div>Profil Saya
    </a>
  </nav>
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="sidebar-user-avatar"><?= strtoupper(substr($_SESSION['username'],0,1)) ?></div>
      <div class="sidebar-user-info">
        <span class="sidebar-user-name"><?= htmlspecialchars($_SESSION['username']) ?></span>
        <span class="sidebar-user-role">Warga</span>
      </div>
      <a href="<?= $base ?>auth/logout.php" class="sidebar-logout" title="Logout"><i class="bi bi-box-arrow-right"></i></a>
    </div>
  </div>
</aside>
<div class="main-content">
  <header class="topbar">
    <button class="topbar-toggle" id="sidebarToggle" aria-label="Toggle menu"><i class="bi bi-list"></i></button>
    <div class="topbar-breadcrumb">
      <h1><?= htmlspecialchars($pageTitle ?? 'Beranda') ?></h1>
      <?php if(!empty($pageSubtitle)): ?><p><?= htmlspecialchars($pageSubtitle) ?></p><?php endif; ?>
    </div>
    <div class="topbar-actions"><?= $topbarActions ?? '' ?></div>
  </header>
  <div class="page-content">
