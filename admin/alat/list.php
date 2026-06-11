<?php
require_once "../../config/auth_check.php";
requireRole("ADMIN");

$search = $_GET["search"] ?? "";
$kategori = $_GET["kategori"] ?? "";
$limit = (int)($_GET["limit"] ?? 10);
$page = max(1, (int)($_GET["page"] ?? 1));
if($limit != 10 && $limit != 20) $limit = 10;
$offset = ($page-1)*$limit;

$kategoriList = $pdo->query("SELECT * FROM katagori ORDER BY nm_katagori ASC")->fetchAll(PDO::FETCH_ASSOC);

$sqlCount = "SELECT COUNT(*) AS total FROM (SELECT b.id_katagori,b.nama_alat,b.harga_alat FROM alat b WHERE 1";
$paramsCount=[];
if($search){ $sqlCount.=" AND b.nama_alat LIKE ?"; $paramsCount[]="%$search%"; }
if($kategori){ $sqlCount.=" AND b.id_katagori=?"; $paramsCount[]=$kategori; }
$sqlCount.=" GROUP BY b.id_katagori,b.nama_alat,b.harga_alat) AS t";
$stmtC=$pdo->prepare($sqlCount); $stmtC->execute($paramsCount);
$totalData=$stmtC->fetch(PDO::FETCH_ASSOC)["total"];
$totalPages=ceil($totalData/$limit);

$sql="SELECT b.id_katagori,k.nm_katagori,b.nama_alat,b.harga_alat,COUNT(*) AS stok_total,SUM(CASE WHEN b.kondisi='BAIK' AND b.status='tersedia' THEN 1 ELSE 0 END) AS stok_tersedia FROM alat b JOIN katagori k ON b.id_katagori=k.id_katagori WHERE 1";
$params=[];
if($search){ $sql.=" AND b.nama_alat LIKE ?"; $params[]="%$search%"; }
if($kategori){ $sql.=" AND b.id_katagori=?"; $params[]=$kategori; }
$sql.=" GROUP BY b.id_katagori,b.nama_alat,b.harga_alat ORDER BY k.nm_katagori ASC,b.nama_alat ASC LIMIT $limit OFFSET $offset";
$stmt=$pdo->prepare($sql); $stmt->execute($params);
$dataAlat=$stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Inventaris Alat";
$pageSubtitle = "Kelola data alat inventaris desa";
$topbarActions = '<a href="tambah.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Tambah Alat</a>';
include "../../config/layout_admin_top.php";
?>

<style>
.filter-card { background:#fff; border:1px solid #e5e7eb; border-radius:var(--radius-lg); padding:16px 20px; margin-bottom:16px; box-shadow:0 1px 4px rgba(0,0,0,0.05); }
.filter-title { font-size:11px; font-weight:700; color:#9ca3af; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:12px; display:flex; align-items:center; gap:6px; }
.filter-grid { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; }
.filter-field { display:flex; flex-direction:column; gap:5px; }
.filter-label { font-size:11px; font-weight:600; color:#6b7280; }
.filter-field.grow { flex:1; min-width:180px; }
.filter-search-wrap { position:relative; }
.filter-search-icon { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#9ca3af; font-size:14px; pointer-events:none; }
.filter-search-input { width:100%; padding:10px 14px 10px 38px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:14px; font-family:inherit; outline:none; transition:border-color 0.2s; background:#fafafa; box-sizing:border-box; }
.filter-search-input:focus { border-color:var(--primary); background:#fff; }
.filter-select { padding:10px 14px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:13px; font-family:inherit; background:#fafafa; color:#374151; outline:none; cursor:pointer; transition:border-color 0.2s; }
.filter-select:focus { border-color:var(--primary); }
.filter-actions { display:flex; gap:8px; align-items:flex-end; padding-bottom:0; }
.btn-filter { padding:10px 18px; background:var(--primary); color:#fff; border:none; border-radius:var(--radius-md); font-size:13px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px; transition:all 0.2s; white-space:nowrap; }
.btn-filter:hover { opacity:0.88; }
.btn-filter-reset { padding:10px 14px; background:#f3f4f6; color:#6b7280; border:none; border-radius:var(--radius-md); font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; display:flex; align-items:center; gap:5px; transition:all 0.2s; white-space:nowrap; }
.btn-filter-reset:hover { background:#e5e7eb; color:#374151; }
.btn-filter-print { padding:10px 14px; background:#059669; color:#fff; border:none; border-radius:var(--radius-md); font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; display:flex; align-items:center; gap:5px; white-space:nowrap; transition:all 0.2s; }
.btn-filter-print:hover { background:#047857; color:#fff; }
</style>

<div class="filter-card">
  <div class="filter-title"><i class="bi bi-funnel-fill"></i> Filter & Pencarian</div>
  <form method="GET">
    <div class="filter-grid">
      <div class="filter-field grow">
        <label class="filter-label"><i class="bi bi-search"></i> Cari Alat</label>
        <div class="filter-search-wrap">
          <i class="bi bi-search filter-search-icon"></i>
          <input type="text" name="search" class="filter-search-input" placeholder="Cari nama alat..." value="<?= htmlspecialchars($search) ?>">
        </div>
      </div>
      <div class="filter-field">
        <label class="filter-label"><i class="bi bi-tags"></i> Kategori</label>
        <select name="kategori" class="filter-select">
          <option value="">Semua Kategori</option>
          <?php foreach($kategoriList as $k): ?>
            <option value="<?= $k['id_katagori'] ?>" <?= $kategori==$k['id_katagori']?'selected':'' ?>><?= htmlspecialchars($k['nm_katagori']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filter-field">
        <label class="filter-label"><i class="bi bi-list-ol"></i> Per Halaman</label>
        <select name="limit" class="filter-select">
          <option value="10" <?= $limit==10?'selected':'' ?>>10 / hal</option>
          <option value="20" <?= $limit==20?'selected':'' ?>>20 / hal</option>
        </select>
      </div>
      <div class="filter-actions">
        <button type="submit" class="btn-filter"><i class="bi bi-funnel"></i> Filter</button>
        <a href="list.php" class="btn-filter-reset" title="Reset filter"><i class="bi bi-arrow-clockwise"></i> Reset</a>
        <a target="_blank" href="alat_print.php?search=<?= urlencode($search) ?>&kategori=<?= urlencode($kategori) ?>&limit=all" class="btn-filter-print" title="Cetak"><i class="bi bi-printer"></i> Cetak</a>
      </div>
    </div>
  </form>
</div>

<!-- Summary info -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
  <p style="font-size:13px;color:var(--gray-500);margin:0;">
    Menampilkan <strong><?= count($dataAlat) ?></strong> dari <strong><?= $totalData ?></strong> jenis alat
  </p>
</div>

<div class="card">
  <div class="card-body-custom" style="padding:0;">
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr><th style="width:50px;">#</th><th>Kategori</th><th>Nama Alat</th><th>Harga/Unit</th><th style="text-align:center;">Stok Total</th><th style="text-align:center;">Stok Tersedia</th><th style="text-align:center;">Aksi</th></tr>
        </thead>
        <tbody>
          <?php if(empty($dataAlat)): ?>
            <tr><td colspan="7"><div class="empty-state"><span class="empty-state-icon"><i class="bi bi-box-seam"></i></span><span class="empty-state-text">Data alat tidak ditemukan</span></div></td></tr>
          <?php endif; ?>
          <?php $no=$offset+1; foreach($dataAlat as $b): ?>
            <tr>
              <td style="color:var(--gray-500);font-size:12px;"><?= $no++ ?></td>
              <td><span class="badge badge-primary"><?= htmlspecialchars($b['nm_katagori']) ?></span></td>
              <td style="font-weight:600;"><?= htmlspecialchars($b['nama_alat']) ?></td>
              <td style="font-family:'Fira Code',monospace;font-size:13px;">Rp <?= number_format($b['harga_alat'],0,',','.') ?></td>
              <td style="text-align:center;">
                <span style="font-weight:700;font-size:15px;"><?= $b['stok_total'] ?></span>
              </td>
              <td style="text-align:center;">
                <span style="font-weight:700;font-size:15px;color:<?= $b['stok_tersedia'] > 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                  <?= $b['stok_tersedia'] ?>
                </span>
              </td>
              <td style="text-align:center;">
                <a href="detail.php?id_katagori=<?= $b['id_katagori'] ?>&nama_alat=<?= urlencode($b['nama_alat']) ?>&harga_alat=<?= $b['harga_alat'] ?>" class="btn btn-info btn-sm">
                  <i class="bi bi-eye"></i> Detail
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if($totalPages > 1): ?>
  <div style="display:flex;justify-content:center;margin-top:20px;">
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

<?php include "../../config/layout_bottom.php"; ?>
