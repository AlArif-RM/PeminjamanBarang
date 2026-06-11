<?php
// user/denda/list.php
// Daftar tagihan denda yang dimiliki warga
// Menampilkan denda BELUM_LUNAS dan riwayat denda yang sudah LUNAS
require_once "../../config/auth_check.php";
requireRole("USER");

$id_user = $_SESSION["id_user"];

$sql = "
  SELECT d.*, dp.id_peminjaman, p.waktu_pinjam, p.waktu_kembali_rencana, p.waktu_kembali_asli
  FROM denda d
  JOIN detail_peminjaman dp ON d.id_detail = dp.id_detail
  JOIN peminjaman p ON dp.id_peminjaman = p.id_peminjaman
  WHERE p.id_user = ?
  ORDER BY d.id_denda DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id_user]);
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle    = "Tagihan Denda";
$pageSubtitle = "Daftar denda peminjaman Anda";
include "../../config/layout_user_top.php";
?>

<div class="card">
  <div class="card-body-custom" style="padding:0;">
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr><th>ID Denda</th><th>ID Peminjaman</th><th>Jenis</th><th>Waktu Pinjam</th><th>Jumlah Denda</th><th>Status</th><th style="text-align:center;">Aksi</th></tr>
        </thead>
        <tbody>
          <?php if(empty($result)): ?>
            <tr><td colspan="7"><div class="empty-state"><span class="empty-state-icon">🎉</span><span class="empty-state-text">Tidak ada tagihan denda. Bagus!</span></div></td></tr>
          <?php endif; ?>
          <?php foreach($result as $row): ?>
            <tr>
              <td><code style="background:var(--gray-100);padding:2px 8px;border-radius:4px;font-size:12px;">#<?= $row['id_denda'] ?></code></td>
              <td><code style="background:var(--gray-100);padding:2px 8px;border-radius:4px;font-size:12px;">#<?= $row['id_peminjaman'] ?></code></td>
              <td><span class="badge badge-danger"><?= $row['jenis'] ?></span></td>
              <td style="font-size:13px;"><?= date('d M Y', strtotime($row['waktu_pinjam'])) ?></td>
              <td style="font-family:'Fira Code',monospace;font-weight:700;color:var(--danger);">Rp <?= number_format($row['jumlah_denda'],0,',','.') ?></td>
              <td>
                <span class="badge <?= $row['status']=='LUNAS'?'badge-success':'badge-danger' ?>">
                  <?= $row['status'] ?>
                </span>
              </td>
              <td style="text-align:center;">
                <a href="detail.php?id=<?= $row['id_denda'] ?>" class="btn btn-info btn-sm"><i class="bi bi-eye"></i> Detail</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include "../../config/layout_bottom.php"; ?>
