<?php
// config/layout_admin_top.php — OPTIMIZED v3
ob_start();

header("Cache-Control: no-store, no-cache, must-revalidate");

$current = basename($_SERVER['PHP_SELF']);
$dir     = basename(dirname($_SERVER['PHP_SELF']));
$path    = $_SERVER['PHP_SELF'];

// Cari posisi folder root project atau root web
// Strategi: hitung kedalaman relatif berdasarkan posisi admin/ atau logs/ atau folder lain
$adminPos = strpos($path, '/admin/');
$logsPos  = strpos($path, '/logs/');
$userPos  = strpos($path, '/user/');
$petugasPos = strpos($path, '/petugas/');
$authPos  = strpos($path, '/auth/');

if ($adminPos !== false) {
    // Di dalam /admin/subfolder/file.php → depth dari admin = subpath count
    $subpath = substr($path, $adminPos + 7);
    $depth   = substr_count($subpath, '/');
    $base    = str_repeat('../', $depth + 1);
} elseif ($logsPos !== false) {
    // /logs/file.php → 1 level dalam, base = '../'
    $subpath = substr($path, $logsPos + 6);
    $depth   = substr_count($subpath, '/');
    $base    = str_repeat('../', $depth + 1);
} elseif ($userPos !== false) {
    $subpath = substr($path, $userPos + 6);
    $depth   = substr_count($subpath, '/');
    $base    = str_repeat('../', $depth + 1);
} elseif ($petugasPos !== false) {
    $subpath = substr($path, $petugasPos + 9);
    $depth   = substr_count($subpath, '/');
    $base    = str_repeat('../', $depth + 1);
} elseif ($authPos !== false) {
    $subpath = substr($path, $authPos + 6);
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
<title><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?> – Admin | SiPinjam Desa</title>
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
  <a href="<?= $base ?>admin/dashboard.php" class="sidebar-brand">
    <div class="sidebar-brand-icon">🏛️</div>
    <div class="sidebar-brand-text">
      <span class="sidebar-brand-name">SiPinjam Desa</span>
      <span class="sidebar-brand-sub">Panel Administrator</span>
    </div>
  </a>
  <nav class="sidebar-nav">
    <div class="sidebar-section-label">Utama</div>
    <a href="<?= $base ?>admin/dashboard.php" class="sidebar-item <?= $current=='dashboard.php'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-speedometer2"></i></div>Dashboard
    </a>
    <div class="sidebar-section-label">Kelola Data</div>
    <a href="<?= $base ?>admin/warga/list.php" class="sidebar-item <?= $dir=='warga'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-people-fill"></i></div>Data Warga
    </a>
    <a href="<?= $base ?>admin/alat/list.php" class="sidebar-item <?= $dir=='alat'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-tools"></i></div>Inventaris Alat
    </a>
    <a href="<?= $base ?>admin/katagori/list.php" class="sidebar-item <?= $dir=='katagori'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-tags-fill"></i></div>Kategori Alat
    </a>
    <a href="<?= $base ?>admin/akun/list.php" class="sidebar-item <?= $dir=='akun'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-person-gear"></i></div>Manajemen Akun
    </a>
    <div class="sidebar-section-label">Aktivitas</div>
    <a href="<?= $base ?>logs/log_booking.php" class="sidebar-item <?= $current=='log_booking.php'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-calendar-check-fill"></i></div>Booking
    </a>
    <a href="<?= $base ?>logs/log_peminjaman.php" class="sidebar-item <?= $current=='log_peminjaman.php'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-arrow-left-right"></i></div>Peminjaman
    </a>
    <a href="<?= $base ?>logs/log_denda.php" class="sidebar-item <?= $current=='log_denda.php'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-receipt-cutoff"></i></div>Denda
    </a>
    <a href="<?= $base ?>logs/log_login.php" class="sidebar-item <?= $current=='log_login.php'?'active':'' ?>">
      <div class="sidebar-item-icon"><i class="bi bi-shield-lock-fill"></i></div>Log Login
    </a>
  </nav>
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="sidebar-user-avatar"><?= strtoupper(substr($_SESSION['username'],0,1)) ?></div>
      <div class="sidebar-user-info">
        <span class="sidebar-user-name"><?= htmlspecialchars($_SESSION['username']) ?></span>
        <span class="sidebar-user-role">Administrator</span>
      </div>
      <a href="<?= $base ?>auth/logout.php" class="sidebar-logout" title="Logout"><i class="bi bi-box-arrow-right"></i></a>
    </div>
  </div>
</aside>
<div class="main-content">
  <header class="topbar">
    <button class="topbar-toggle" id="sidebarToggle" aria-label="Toggle menu"><i class="bi bi-list"></i></button>
    <div class="topbar-breadcrumb">
      <h1><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h1>
      <?php if(!empty($pageSubtitle)): ?><p><?= htmlspecialchars($pageSubtitle) ?></p><?php endif; ?>
    </div>
    <div class="topbar-actions"><?= $topbarActions ?? '' ?></div>
  </header>
  <div class="page-content">
