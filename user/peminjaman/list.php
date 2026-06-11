<?php
// user/peminjaman/list.php
// Daftar peminjaman aktif dan riwayat peminjaman milik warga yang sedang login
require_once "../../config/auth_check.php";
requireRole("USER");

$id_user = $_SESSION["id_user"];
$status  = $_GET["status"] ?? "";
$where   = "WHERE p.id_user=?";
$params  = [$id_user];
if($status){ $where .= " AND p.status=?"; $params[] = $status; }

// PERBAIKAN: sertakan nama alat + kategori via subquery agar tidak perlu query per baris
$sql  = "
  SELECT p.*,
    (SELECT br.nama_alat
     FROM detail_peminjaman dp
     JOIN alat br ON dp.id_alat = br.id_alat
     WHERE dp.id_peminjaman = p.id_peminjaman
     LIMIT 1) AS nama_alat,
    (SELECT k.nm_katagori
     FROM detail_peminjaman dp
     JOIN alat br ON dp.id_alat = br.id_alat
     JOIN katagori k ON br.id_katagori = k.id_katagori
     WHERE dp.id_peminjaman = p.id_peminjaman
     LIMIT 1) AS nm_katagori,
    (SELECT COUNT(*) FROM detail_peminjaman dp WHERE dp.id_peminjaman = p.id_peminjaman) AS jumlah_unit
  FROM peminjaman p $where ORDER BY p.id_peminjaman DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle    = "Peminjaman Saya";
$pageSubtitle = "Status dan riwayat peminjaman alat";
$topbarActions = '<a href="../alat/list.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Ajukan Pinjam</a>';
include "../../config/layout_user_top.php";
?>

<div class="filter-bar">
  <form method="GET">
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <select name="status" class="form-select" style="max-width:220px;">
        <option value="">-- Semua Status --</option>
        <?php foreach(['PENDING','DISETUJUI','DIPINJAM','SELESAI','DITOLAK','BERMASALAH'] as $s): ?>
          <option value="<?= $s ?>" <?= $status==$s?'selected':'' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button>
      <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-body-custom" style="padding:0;">
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr><th>ID</th><th>Alat</th><th>Waktu Pinjam</th><th>Rencana Kembali</th><th>Tipe</th><th>Status</th><th style="text-align:center;">Aksi</th></tr>
        </thead>
        <tbody>
          <?php if(empty($result)): ?>
            <tr><td colspan="6"><div class="empty-state"><span class="empty-state-icon"><i class="bi bi-arrow-left-right"></i></span><span class="empty-state-text">Belum ada peminjaman</span></div></td></tr>
          <?php endif; ?>
          <?php foreach($result as $row): ?>
            <tr>
              <td><code style="background:var(--gray-100);padding:2px 8px;border-radius:4px;font-size:12px;">#<?= $row['id_peminjaman'] ?></code></td>
              <td>
                <div style="font-weight:600;font-size:13.5px;"><?= htmlspecialchars($row['nama_alat'] ?? '-') ?></div>
                <div style="font-size:11.5px;color:var(--gray-500);"><?= htmlspecialchars($row['nm_katagori'] ?? '') ?><?= ($row['jumlah_unit'] ?? 0) > 1 ? ' · '.$row['jumlah_unit'].' unit' : '' ?></div>
              </td>
              <td><?= date('d M Y H:i', strtotime($row['waktu_pinjam'])) ?></td>
              <td><?= date('d M Y H:i', strtotime($row['waktu_kembali_rencana'])) ?></td>
              <td><span class="badge badge-gray"><?= $row['tipe_durasi'] ?></span></td>
              <td><span class="badge status-<?= $row['status'] ?>"><?= $row['status'] ?></span></td>
              <td style="text-align:center;">
                <div style="display:inline-flex;gap:6px;">
                  <a href="detail.php?id=<?= $row['id_peminjaman'] ?>" class="btn btn-info btn-sm"><i class="bi bi-eye"></i> Detail</a>
                  <?php if($row['status']=='PENDING'): ?>
                    <a href="batal.php?id=<?= $row['id_peminjaman'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Batalkan peminjaman ini?')"><i class="bi bi-x-circle"></i></a>
                  <?php elseif($row['status']=='DIPINJAM'): ?>
                    <a href="kembalikan.php?id=<?= $row['id_peminjaman'] ?>" class="btn btn-warning btn-sm" onclick="return confirm('Ajukan pengembalian?')"><i class="bi bi-box-arrow-left"></i> Kembalikan</a>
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

<?php include "../../config/layout_bottom.php"; ?>
