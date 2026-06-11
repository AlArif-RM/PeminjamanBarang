<?php
// user/alat/list.php
// Katalog alat inventaris yang tersedia untuk dipinjam oleh warga
// Warga dapat melihat stok dan membuat booking dari halaman ini
require_once "../../config/auth_check.php";
requireRole("USER");
require_once "../../config/cek_akun_aktif.php";

$id_user    = $_SESSION["id_user"];
$statusAkun = cekStatusAkun($pdo, $id_user);

$search   = $_GET["search"]   ?? "";
$kategori = $_GET["kategori"] ?? "";
$limit    = (int)($_GET["limit"] ?? 12);
$page     = max(1, (int)($_GET["page"] ?? 1));
if (!in_array($limit, [12, 24])) $limit = 12;
$offset = ($page - 1) * $limit;

$kategoriList = $pdo->query("SELECT * FROM katagori ORDER BY nm_katagori ASC")->fetchAll(PDO::FETCH_ASSOC);

// Count
$sqlCount = "SELECT COUNT(*) AS total FROM (SELECT b.id_katagori,b.nama_alat,b.harga_alat FROM alat b WHERE 1";
$pc = [];
if ($search)   { $sqlCount .= " AND b.nama_alat LIKE ?"; $pc[] = "%$search%"; }
if ($kategori) { $sqlCount .= " AND b.id_katagori=?";      $pc[] = $kategori;   }
$sqlCount .= " GROUP BY b.id_katagori,b.nama_alat,b.harga_alat) t";
$stmtC = $pdo->prepare($sqlCount); $stmtC->execute($pc);
$totalData  = $stmtC->fetch(PDO::FETCH_ASSOC)["total"];
$totalPages = ceil($totalData / $limit);

// Data
$sql = "
  SELECT b.id_katagori, k.nm_katagori, b.nama_alat, b.harga_alat,
    COUNT(*) AS stok_total,
    SUM(CASE WHEN b.kondisi='BAIK' AND b.status='tersedia' THEN 1 ELSE 0 END) AS stok_tersedia
  FROM alat b JOIN katagori k ON b.id_katagori=k.id_katagori WHERE 1";
$params = [];
if ($search)   { $sql .= " AND b.nama_alat LIKE ?"; $params[] = "%$search%"; }
if ($kategori) { $sql .= " AND b.id_katagori=?";      $params[] = $kategori;   }
$sql .= " GROUP BY b.id_katagori,b.nama_alat,b.harga_alat ORDER BY k.nm_katagori ASC,b.nama_alat ASC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$dataAlat = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle    = "Katalog Alat";
$pageSubtitle = "Temukan dan pinjam alat inventaris desa";
// Hitung jumlah item di keranjang
$stmtKtotal = $pdo->prepare("SELECT COALESCE(SUM(ki.jumlah),0) as total FROM keranjang k JOIN keranjang_item ki ON k.id_keranjang=ki.id_keranjang WHERE k.id_user=?");
$stmtKtotal->execute([$id_user]);
$jumlahKeranjang = (int)$stmtKtotal->fetchColumn();

$topbarActions = $statusAkun['aktif']
  ? '<a href="../keranjang/index.php" class="btn btn-outline-primary btn-sm" style="position:relative;">
       <i class="bi bi-cart3"></i> Keranjang
       ' . ($jumlahKeranjang > 0 ? "<span style='position:absolute;top:-6px;right:-6px;background:#dc2626;color:#fff;font-size:10px;font-weight:700;width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center;'>{$jumlahKeranjang}</span>" : '') . '
     </a>'
  : '<span class="badge badge-danger" style="font-size:13px;padding:7px 14px;"><i class="bi bi-ban"></i> Akun Diblokir</span>';
include "../../config/layout_user_top.php";
?>

<?php if(!$statusAkun['aktif']): ?>
  <div class="alert alert-danger" style="border-left:4px solid var(--danger);">
    <span class="alert-icon"><i class="bi bi-ban"></i></span>
    <div>
      <strong>Akun Anda sedang diblokir.</strong>
      <span style="font-size:13px;display:block;margin-top:2px;"><?= $statusAkun['alasan'] ?> Anda masih dapat melihat katalog, namun tidak bisa melakukan booking atau peminjaman.</span>
    </div>
  </div>
<?php endif; ?>

<?php if(isset($_SESSION['flash_error'])): ?>
  <div class="alert alert-danger" data-auto-close>
    <span class="alert-icon"><i class="bi bi-exclamation-circle-fill"></i></span>
    <div><strong>Akses Ditolak:</strong> <?= $_SESSION['flash_error'] ?></div>
  </div>
  <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<!-- Search & Filter Bar -->
<div class="filter-bar" style="margin-bottom:20px;">
  <form method="GET">
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
      <div style="flex:1;min-width:200px;">
        <label style="font-size:12px;font-weight:600;color:var(--gray-500);margin-bottom:5px;display:block;">Cari Alat</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="text" name="search" class="form-control" placeholder="Nama alat..." value="<?= htmlspecialchars($search) ?>">
        </div>
      </div>
      <div style="min-width:180px;">
        <label style="font-size:12px;font-weight:600;color:var(--gray-500);margin-bottom:5px;display:block;">Kategori</label>
        <select name="kategori" class="form-select">
          <option value="">Semua Kategori</option>
          <?php foreach($kategoriList as $k): ?>
            <option value="<?= $k['id_katagori'] ?>" <?= $kategori==$k['id_katagori']?'selected':'' ?>><?= htmlspecialchars($k['nm_katagori']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="min-width:140px;">
        <label style="font-size:12px;font-weight:600;color:var(--gray-500);margin-bottom:5px;display:block;">Tampilkan</label>
        <select name="limit" class="form-select">
          <option value="12" <?= $limit==12?'selected':'' ?>>12 per halaman</option>
          <option value="24" <?= $limit==24?'selected':'' ?>>24 per halaman</option>
        </select>
      </div>
      <div style="display:flex;gap:8px;align-self:flex-end;">
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button>
        <a href="list.php" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
      </div>
    </div>
  </form>
</div>

<!-- Result info -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:8px;">
  <p style="font-size:13px;color:var(--gray-500);margin:0;">
    Menampilkan <strong><?= count($dataAlat) ?></strong> dari <strong><?= $totalData ?></strong> jenis alat
    <?php if($search || $kategori): ?>
      <?php if($search): ?> &nbsp;· Hasil pencarian "<strong><?= htmlspecialchars($search) ?></strong>"<?php endif; ?>
      <?php if($kategori): ?>
        &nbsp;· Kategori: <strong><?php foreach($kategoriList as $k) if($k['id_katagori']==$kategori) echo htmlspecialchars($k['nm_katagori']); ?></strong>
      <?php endif; ?>
    <?php endif; ?>
  </p>
  <!-- Quick filter chips -->
  <div style="display:flex;gap:6px;flex-wrap:wrap;">
    <a href="?<?= $search?'search='.urlencode($search).'&':'' ?>" class="badge <?= !$kategori?'badge-primary':'badge-gray' ?>" style="text-decoration:none;padding:5px 12px;cursor:pointer;">Semua</a>
    <?php foreach($kategoriList as $k): ?>
      <a href="?<?= $search?'search='.urlencode($search).'&':'' ?>kategori=<?= $k['id_katagori'] ?>"
         class="badge <?= $kategori==$k['id_katagori']?'badge-primary':'badge-gray' ?>" style="text-decoration:none;padding:5px 12px;cursor:pointer;">
        <?= htmlspecialchars($k['nm_katagori']) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<?php if(empty($dataAlat)): ?>
  <div class="card">
    <div class="card-body-custom">
      <div class="empty-state" style="padding:80px 20px;">
        <span class="empty-state-icon"><i class="bi bi-box-seam"></i></span>
        <span class="empty-state-text">Tidak ada alat yang ditemukan.<br><a href="list.php" style="color:var(--primary);">Reset pencarian</a></span>
      </div>
    </div>
  </div>
<?php else: ?>

<!-- CARD GRID KATALOG -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:18px;margin-bottom:24px;">
  <?php foreach($dataAlat as $b): ?>
    <?php $tersedia = $b['stok_tersedia'] > 0; ?>
    <div class="card" style="border-radius:var(--radius-lg);overflow:hidden;transition:box-shadow 0.2s,transform 0.2s;<?= !$tersedia?'opacity:0.75':'' ?>" onmouseover="this.style.boxShadow='var(--shadow-lg)';this.style.transform='translateY(-3px)'" onmouseout="this.style.boxShadow='';this.style.transform=''">

      <!-- Card header visual -->
      <div style="height:90px;background:<?= $tersedia?'linear-gradient(135deg,var(--primary) 0%,var(--primary-light) 100%)':'linear-gradient(135deg,#94a3b8 0%,#64748b 100%)' ?>;display:flex;align-items:center;justify-content:center;position:relative;">
        <i class="bi bi-<?= $tersedia?'box-seam-fill':'box-seam' ?>" style="font-size:36px;color:rgba(255,255,255,<?= $tersedia?'0.9':'0.5' ?>);"></i>
        <!-- Status badge top-right -->
        <span style="position:absolute;top:10px;right:10px;background:<?= $tersedia?'rgba(255,255,255,0.95)':'rgba(0,0,0,0.25)' ?>;color:<?= $tersedia?'var(--primary)':'rgba(255,255,255,0.7)' ?>;font-size:10.5px;font-weight:700;padding:3px 9px;border-radius:20px;letter-spacing:0.3px;">
          <?= $tersedia ? '✓ TERSEDIA' : '✗ HABIS' ?>
        </span>
        <!-- Category chip bottom-left -->
        <span style="position:absolute;bottom:10px;left:10px;background:rgba(0,0,0,0.25);color:rgba(255,255,255,0.9);font-size:10px;font-weight:600;padding:2px 8px;border-radius:12px;">
          <?= htmlspecialchars($b['nm_katagori']) ?>
        </span>
      </div>

      <!-- Card body -->
      <div style="padding:16px;">
        <h4 style="font-size:15px;font-weight:700;color:var(--dark);margin:0 0 6px;line-height:1.3;"><?= htmlspecialchars($b['nama_alat']) ?></h4>
        <p style="font-size:13px;color:var(--gray-500);margin:0 0 12px;">
          <i class="bi bi-currency-dollar" style="font-size:12px;"></i>
          <span style="font-family:'Fira Code',monospace;font-weight:600;color:var(--dark);">Rp <?= number_format($b['harga_alat'],0,',','.') ?></span>
          <span style="color:var(--gray-300);margin:0 4px;">·</span>
          <span style="font-size:12px;">jaminan/unit</span>
        </p>

        <!-- Stok info -->
        <div style="display:flex;gap:8px;margin-bottom:14px;">
          <div style="flex:1;background:var(--gray-50);border-radius:8px;padding:8px;text-align:center;">
            <div style="font-size:18px;font-weight:800;color:var(--dark);font-family:'Fira Code',monospace;"><?= $b['stok_total'] ?></div>
            <div style="font-size:10px;color:var(--gray-500);font-weight:600;text-transform:uppercase;letter-spacing:0.3px;">Total Unit</div>
          </div>
          <div style="flex:1;background:<?= $tersedia?'var(--success-light)':'var(--danger-light)' ?>;border-radius:8px;padding:8px;text-align:center;">
            <div style="font-size:18px;font-weight:800;color:<?= $tersedia?'var(--success)':'var(--danger)' ?>;font-family:'Fira Code',monospace;"><?= $b['stok_tersedia'] ?></div>
            <div style="font-size:10px;color:<?= $tersedia?'var(--success)':'var(--danger)' ?>;font-weight:600;text-transform:uppercase;letter-spacing:0.3px;">Tersedia</div>
          </div>
        </div>

        <!-- Action buttons -->
        <?php if(!$tersedia): ?>
          <div style="text-align:center;padding:8px;background:var(--gray-100);border-radius:var(--radius-sm);font-size:13px;color:var(--gray-500);font-weight:600;">
            <i class="bi bi-x-circle"></i> Stok Habis
          </div>
        <?php elseif(!$statusAkun['aktif']): ?>
          <div style="text-align:center;padding:8px;background:var(--danger-light);border-radius:var(--radius-sm);font-size:12.5px;color:var(--danger);font-weight:600;">
            <i class="bi bi-lock-fill"></i> Akun Diblokir
          </div>
        <?php else: ?>
          <a href="../keranjang/tambah.php?nama_alat=<?= urlencode($b['nama_alat']) ?>&id_katagori=<?= $b['id_katagori'] ?>&jumlah=1"
             class="btn btn-primary btn-sm" style="width:100%;justify-content:center;">
            <i class="bi bi-cart-plus"></i> Tambah ke Keranjang
          </a>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Pagination -->
<?php if($totalPages > 1): ?>
  <div style="display:flex;justify-content:center;margin-top:8px;">
    <nav class="pagination">
      <div class="page-item <?= $page<=1?'disabled':'' ?>">
        <a class="page-link" href="?search=<?= urlencode($search) ?>&kategori=<?= urlencode($kategori) ?>&limit=<?= $limit ?>&page=<?= $page-1 ?>"><i class="bi bi-chevron-left"></i></a>
      </div>
      <?php for($i=1;$i<=$totalPages;$i++): ?>
        <div class="page-item <?= $page==$i?'active':'' ?>">
          <a class="page-link" href="?search=<?= urlencode($search) ?>&kategori=<?= urlencode($kategori) ?>&limit=<?= $limit ?>&page=<?= $i ?>"><?= $i ?></a>
        </div>
      <?php endfor; ?>
      <div class="page-item <?= $page>=$totalPages?'disabled':'' ?>">
        <a class="page-link" href="?search=<?= urlencode($search) ?>&kategori=<?= urlencode($kategori) ?>&limit=<?= $limit ?>&page=<?= $page+1 ?>"><i class="bi bi-chevron-right"></i></a>
      </div>
    </nav>
  </div>
<?php endif; ?>
<?php endif; ?>

<?php include "../../config/layout_bottom.php"; ?>
