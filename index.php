<?php
session_start();
if (isset($_SESSION["id_user"])) {
    $role = $_SESSION["role"];
    if ($role == "USER")    { header("Location: user/dashboard.php"); exit; }
    if ($role == "PETUGAS") { header("Location: petugas/dashboard.php"); exit; }
    if ($role == "ADMIN")   { header("Location: admin/dashboard.php"); exit; }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>SiPinjam Desa — Sistem Peminjaman Alat Inventaris</title>
<link rel="stylesheet" href="assets/css/bootstrap-icons-offline.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;min-height:100vh;background:#060f1e;color:#fff;-webkit-font-smoothing:antialiased;overflow-x:hidden}

/* ── Background glow ── */
.bg-glow{position:fixed;inset:0;z-index:0;pointer-events:none;overflow:hidden}
.bg-glow::before{content:'';position:absolute;width:700px;height:700px;border-radius:50%;background:radial-gradient(circle,rgba(22,163,74,.13) 0%,transparent 65%);top:-250px;right:-200px;animation:glowPulse 6s ease-in-out infinite}
.bg-glow::after{content:'';position:absolute;width:500px;height:500px;border-radius:50%;background:radial-gradient(circle,rgba(59,130,246,.08) 0%,transparent 65%);bottom:-150px;left:-150px}
.bg-glow-mid{position:absolute;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(139,92,246,.06) 0%,transparent 65%);top:50%;left:50%;transform:translate(-50%,-50%)}
@keyframes glowPulse{0%,100%{opacity:1}50%{opacity:.55}}

/* ── Grid dots background ── */
.bg-grid{position:fixed;inset:0;z-index:0;pointer-events:none;background-image:radial-gradient(rgba(255,255,255,.035) 1px,transparent 1px);background-size:32px 32px}

/* ── Nav ── */
nav{position:fixed;top:0;left:0;right:0;z-index:100;padding:0 36px;height:62px;display:flex;align-items:center;justify-content:space-between;background:rgba(6,15,30,.85);backdrop-filter:blur(14px);border-bottom:1px solid rgba(255,255,255,.07)}
.nav-brand{display:flex;align-items:center;gap:11px;font-size:16px;font-weight:800;color:#fff;text-decoration:none}
.nav-brand-icon{width:36px;height:36px;background:linear-gradient(135deg,#16a34a,#22c55e);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0;box-shadow:0 4px 12px rgba(22,163,74,.4)}
.nav-actions{display:flex;gap:8px;align-items:center}
.btn-nav{padding:8px 18px;border-radius:9px;font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;font-family:inherit;text-decoration:none;display:inline-flex;align-items:center;gap:6px;border:none;line-height:1}
.btn-ghost{background:rgba(255,255,255,.07);color:rgba(255,255,255,.82);border:1px solid rgba(255,255,255,.12)}
.btn-ghost:hover{background:rgba(255,255,255,.13);color:#fff;border-color:rgba(255,255,255,.2)}
.btn-green{background:linear-gradient(135deg,#16a34a,#22c55e);color:#fff;box-shadow:0 3px 12px rgba(22,163,74,.35)}
.btn-green:hover{transform:translateY(-1px);box-shadow:0 6px 18px rgba(22,163,74,.5)}

/* ── Hero ── */
.hero{position:relative;z-index:1;min-height:100vh;display:flex;align-items:center;justify-content:center;text-align:center;padding:100px 20px 60px}
.hero-content{max-width:760px}
.hero-badge{display:inline-flex;align-items:center;gap:9px;background:rgba(22,163,74,.1);border:1px solid rgba(22,163,74,.28);color:#4ade80;padding:6px 16px;border-radius:99px;font-size:12px;font-weight:600;margin-bottom:24px;letter-spacing:.3px}
.badge-dot{width:7px;height:7px;border-radius:50%;background:#4ade80;flex-shrink:0;animation:dotPulse 1.8s ease infinite}
@keyframes dotPulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.3;transform:scale(.6)}}
h1.hero-title{font-size:clamp(38px,6vw,68px);font-weight:900;line-height:1.06;letter-spacing:-2px;margin-bottom:20px}
.accent{background:linear-gradient(135deg,#4ade80 0%,#16a34a 60%);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.hero-desc{font-size:16.5px;color:rgba(255,255,255,.52);line-height:1.75;max-width:540px;margin:0 auto 34px}
.hero-cta{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-bottom:56px}
.btn-cta-p{padding:14px 28px;background:linear-gradient(135deg,#16a34a,#22c55e);color:#fff;border-radius:12px;font-size:14.5px;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:8px;box-shadow:0 6px 24px rgba(22,163,74,.45);transition:all .18s}
.btn-cta-p:hover{transform:translateY(-2px);box-shadow:0 12px 32px rgba(22,163,74,.55)}
.btn-cta-s{padding:14px 28px;background:rgba(255,255,255,.07);color:rgba(255,255,255,.88);border-radius:12px;font-size:14.5px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:8px;border:1px solid rgba(255,255,255,.14);transition:all .18s}
.btn-cta-s:hover{background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.22)}
.btn-cta-p i,.btn-cta-s i{font-size:15px}

/* ── Stats bar ── */
.stats-bar{display:flex;justify-content:center;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.09);border-radius:16px;overflow:hidden;max-width:580px;margin:0 auto}
.stat-i{flex:1;padding:18px 12px;text-align:center;border-right:1px solid rgba(255,255,255,.07)}
.stat-i:last-child{border-right:none}
.stat-v{font-size:24px;font-weight:900;color:#4ade80;line-height:1;margin-bottom:4px;font-family:monospace}
.stat-l{font-size:10px;color:rgba(255,255,255,.32);text-transform:uppercase;letter-spacing:.8px;font-weight:600}

/* ── Features ── */
.feat-section{position:relative;z-index:1;padding:70px 32px 80px;max-width:1080px;margin:0 auto}
.feat-title{text-align:center;font-size:30px;font-weight:900;letter-spacing:-.6px;margin-bottom:8px}
.feat-sub{text-align:center;font-size:14px;color:rgba(255,255,255,.38);margin-bottom:44px;line-height:1.6}
.feat-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.feat-card{background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);border-radius:16px;padding:26px;transition:all .2s;position:relative;overflow:hidden}
.feat-card::before{content:'';position:absolute;inset:0;border-radius:16px;opacity:0;transition:opacity .2s;background:linear-gradient(135deg,rgba(22,163,74,.05),transparent)}
.feat-card:hover{background:rgba(255,255,255,.055);border-color:rgba(255,255,255,.13);transform:translateY(-3px);box-shadow:0 12px 32px rgba(0,0,0,.25)}
.feat-card:hover::before{opacity:1}
.feat-icon-wrap{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-bottom:16px;position:relative;z-index:1}
.feat-icon-wrap i{font-size:22px}
.feat-name{font-size:14.5px;font-weight:700;margin-bottom:8px;position:relative;z-index:1}
.feat-desc{font-size:13px;color:rgba(255,255,255,.42);line-height:1.7;position:relative;z-index:1}

/* ── Roles section ── */
.roles-section{position:relative;z-index:1;padding:0 32px 80px;max-width:1080px;margin:0 auto}
.roles-title{text-align:center;font-size:26px;font-weight:800;letter-spacing:-.4px;margin-bottom:6px}
.roles-sub{text-align:center;font-size:13.5px;color:rgba(255,255,255,.38);margin-bottom:36px}
.roles-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.role-card{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.09);border-radius:14px;padding:24px;display:flex;flex-direction:column;gap:14px;transition:all .2s}
.role-card:hover{background:rgba(255,255,255,.07);border-color:rgba(255,255,255,.15);transform:translateY(-2px)}
.role-card-header{display:flex;align-items:center;gap:12px}
.role-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.role-icon i{font-size:20px}
.role-name{font-size:15px;font-weight:800;color:#fff}
.role-sub{font-size:11.5px;color:rgba(255,255,255,.38);margin-top:1px}
.role-features{display:flex;flex-direction:column;gap:7px}
.role-feat-item{display:flex;align-items:center;gap:8px;font-size:12.5px;color:rgba(255,255,255,.58)}
.role-feat-item i{font-size:12px;flex-shrink:0}

/* ── Footer ── */
footer{position:relative;z-index:1;text-align:center;padding:28px;border-top:1px solid rgba(255,255,255,.07);font-size:12.5px;color:rgba(255,255,255,.22)}

/* ── Responsive ── */
@media(max-width:768px){
  nav{padding:0 16px}
  .feat-grid,.roles-grid{grid-template-columns:1fr}
  .feat-section,.roles-section{padding-left:16px;padding-right:16px}
  .stats-bar{flex-direction:column;max-width:280px}
  .stat-i{border-right:none;border-bottom:1px solid rgba(255,255,255,.07);padding:14px}
  .stat-i:last-child{border-bottom:none}
  h1.hero-title{letter-spacing:-1px}
}
@media(max-width:480px){
  nav{height:56px}
  .btn-nav span{display:none}
  .hero{padding:80px 16px 40px}
  .hero-desc{font-size:15px}
  .btn-cta-p,.btn-cta-s{padding:12px 20px;font-size:13.5px}
  .feat-section,.roles-section{padding-top:50px;padding-bottom:50px}
}
</style>
</head>
<body>
<div class="bg-glow"><div class="bg-glow-mid"></div></div>
<div class="bg-grid"></div>

<!-- NAV -->
<nav>
  <a href="index.php" class="nav-brand">
    <div class="nav-brand-icon">🏛️</div>
    SiPinjam Desa
  </a>
  <div class="nav-actions">
    <a href="auth/login.php" class="btn-nav btn-ghost">
      <i class="bi bi-box-arrow-in-right"></i><span> Masuk</span>
    </a>
    <a href="auth/register.php" class="btn-nav btn-green">
      <i class="bi bi-person-plus-fill"></i><span> Daftar</span>
    </a>
  </div>
</nav>

<!-- HERO -->
<div class="hero">
  <div class="hero-content">
    <div class="hero-badge">
      <span class="badge-dot"></span>
      Sistem Peminjaman Digital Desa
    </div>
    <h1 class="hero-title">
      Pinjam Alat Desa<br>
      <span class="accent">Mudah, Cepat &amp; Transparan</span>
    </h1>
    <p class="hero-desc">
      Platform digital pengelolaan peminjaman inventaris desa. Booking online,
      persetujuan real-time, dan laporan lengkap — tanpa memerlukan internet luar.
    </p>
    <div class="hero-cta">
      <a href="auth/register.php" class="btn-cta-p">
        <i class="bi bi-person-plus-fill"></i> Mulai Sekarang
      </a>
      <a href="auth/login.php" class="btn-cta-s">
        <i class="bi bi-box-arrow-in-right"></i> Sudah Punya Akun
      </a>
    </div>
    <div class="stats-bar">
      <div class="stat-i"><div class="stat-v">100%</div><div class="stat-l">Digital</div></div>
      <div class="stat-i"><div class="stat-v">3</div><div class="stat-l">Tipe User</div></div>
      <div class="stat-i"><div class="stat-v">24/7</div><div class="stat-l">Akses</div></div>
      <div class="stat-i"><div class="stat-v">Offline</div><div class="stat-l">Ready</div></div>
    </div>
  </div>
</div>

<!-- FEATURES -->
<div class="feat-section">
  <h2 class="feat-title">Mengapa SiPinjam Desa?</h2>
  <p class="feat-sub">Dirancang khusus untuk kemudahan warga dan transparansi pengelolaan inventaris desa</p>
  <div class="feat-grid">
    <div class="feat-card">
      <div class="feat-icon-wrap" style="background:rgba(22,163,74,.15);">
        <i class="bi bi-calendar-check-fill" style="color:#4ade80;"></i>
      </div>
      <div class="feat-name">Booking Online</div>
      <div class="feat-desc">Pemesanan alat kapan saja tanpa harus datang langsung ke kantor desa.</div>
    </div>
    <div class="feat-card">
      <div class="feat-icon-wrap" style="background:rgba(59,130,246,.15);">
        <i class="bi bi-shield-check-fill" style="color:#60a5fa;"></i>
      </div>
      <div class="feat-name">Multi-Role Aman</div>
      <div class="feat-desc">Sistem terpisah untuk Admin, Petugas, dan Warga dengan hak akses berbeda.</div>
    </div>
    <div class="feat-card">
      <div class="feat-icon-wrap" style="background:rgba(245,158,11,.15);">
        <i class="bi bi-bar-chart-line-fill" style="color:#fbbf24;"></i>
      </div>
      <div class="feat-name">Laporan &amp; Log</div>
      <div class="feat-desc">Log booking, peminjaman, dan denda tersedia penuh untuk audit transparansi.</div>
    </div>
    <div class="feat-card">
      <div class="feat-icon-wrap" style="background:rgba(139,92,246,.15);">
        <i class="bi bi-phone-fill" style="color:#a78bfa;"></i>
      </div>
      <div class="feat-name">Responsif Mobile</div>
      <div class="feat-desc">Berjalan sempurna di HP via IP lokal, tanpa internet dari luar jaringan desa.</div>
    </div>
    <div class="feat-card">
      <div class="feat-icon-wrap" style="background:rgba(6,182,212,.15);">
        <i class="bi bi-bell-fill" style="color:#22d3ee;"></i>
      </div>
      <div class="feat-name">Status Real-Time</div>
      <div class="feat-desc">Pantau status booking dan peminjaman langsung di setiap tahap proses.</div>
    </div>
    <div class="feat-card">
      <div class="feat-icon-wrap" style="background:rgba(239,68,68,.15);">
        <i class="bi bi-receipt-cutoff" style="color:#f87171;"></i>
      </div>
      <div class="feat-name">Manajemen Denda</div>
      <div class="feat-desc">Denda otomatis untuk kerusakan atau kehilangan. Pembayaran dan verifikasi digital.</div>
    </div>
  </div>
</div>

<!-- ROLES -->
<div class="roles-section">
  <h2 class="roles-title">Siapa Penggunanya?</h2>
  <p class="roles-sub">Tiga peran dengan akses dan tanggung jawab berbeda</p>
  <div class="roles-grid">
    <div class="role-card">
      <div class="role-card-header">
        <div class="role-icon" style="background:rgba(239,68,68,.15);">
          <i class="bi bi-person-badge-fill" style="color:#f87171;"></i>
        </div>
        <div>
          <div class="role-name">Admin</div>
          <div class="role-sub">Pengelola Sistem</div>
        </div>
      </div>
      <div class="role-features">
        <div class="role-feat-item"><i class="bi bi-check-circle-fill" style="color:#4ade80;"></i>Kelola data warga &amp; akun</div>
        <div class="role-feat-item"><i class="bi bi-check-circle-fill" style="color:#4ade80;"></i>Tambah &amp; edit inventaris alat</div>
        <div class="role-feat-item"><i class="bi bi-check-circle-fill" style="color:#4ade80;"></i>Lihat semua log aktivitas</div>
        <div class="role-feat-item"><i class="bi bi-check-circle-fill" style="color:#4ade80;"></i>Monitor log login pengguna</div>
      </div>
    </div>
    <div class="role-card">
      <div class="role-card-header">
        <div class="role-icon" style="background:rgba(245,158,11,.15);">
          <i class="bi bi-person-workspace" style="color:#fbbf24;"></i>
        </div>
        <div>
          <div class="role-name">Petugas</div>
          <div class="role-sub">Operator Lapangan</div>
        </div>
      </div>
      <div class="role-features">
        <div class="role-feat-item"><i class="bi bi-check-circle-fill" style="color:#4ade80;"></i>Proses booking &amp; peminjaman</div>
        <div class="role-feat-item"><i class="bi bi-check-circle-fill" style="color:#4ade80;"></i>Serah terima alat ke warga</div>
        <div class="role-feat-item"><i class="bi bi-check-circle-fill" style="color:#4ade80;"></i>Proses pengembalian alat</div>
        <div class="role-feat-item"><i class="bi bi-check-circle-fill" style="color:#4ade80;"></i>Konfirmasi pembayaran denda</div>
      </div>
    </div>
    <div class="role-card">
      <div class="role-card-header">
        <div class="role-icon" style="background:rgba(59,130,246,.15);">
          <i class="bi bi-people-fill" style="color:#60a5fa;"></i>
        </div>
        <div>
          <div class="role-name">Warga</div>
          <div class="role-sub">Peminjam Alat</div>
        </div>
      </div>
      <div class="role-features">
        <div class="role-feat-item"><i class="bi bi-check-circle-fill" style="color:#4ade80;"></i>Lihat katalog alat tersedia</div>
        <div class="role-feat-item"><i class="bi bi-check-circle-fill" style="color:#4ade80;"></i>Booking &amp; pinjam alat online</div>
        <div class="role-feat-item"><i class="bi bi-check-circle-fill" style="color:#4ade80;"></i>Pantau status peminjaman</div>
        <div class="role-feat-item"><i class="bi bi-check-circle-fill" style="color:#4ade80;"></i>Lihat &amp; bayar denda</div>
      </div>
    </div>
  </div>
</div>

<footer>
  © <?= date('Y') ?> SiPinjam Desa &mdash; Sistem Peminjaman Inventaris Alat Desa Digital
</footer>
</body>
</html>
