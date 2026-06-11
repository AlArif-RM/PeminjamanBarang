<?php
// user/keranjang/index.php
// Halaman utama keranjang: tampilkan item, tombol submit pinjam/booking

require_once "../../config/auth_check.php";
requireRole("USER");
require_once "../../config/cek_akun_aktif.php";

$id_user    = $_SESSION["id_user"];
$statusAkun = cekStatusAkun($pdo, $id_user);

if (!$statusAkun['aktif']) {
    $_SESSION['flash_error'] = $statusAkun['alasan'];
    header("Location: ../alat/list.php");
    exit;
}

// Ambil atau buat keranjang aktif user
$stmtK = $pdo->prepare("SELECT id_keranjang FROM keranjang WHERE id_user = ? ORDER BY id_keranjang DESC LIMIT 1");
$stmtK->execute([$id_user]);
$keranjang = $stmtK->fetch(PDO::FETCH_ASSOC);

$id_keranjang = $keranjang ? $keranjang['id_keranjang'] : null;

// Ambil items jika ada keranjang
$items = [];
if ($id_keranjang) {
    $stmtI = $pdo->prepare("
        SELECT ki.id_item, ki.id_katagori, ki.nama_alat, ki.jumlah,
               k.nm_katagori,
               (SELECT COUNT(*) FROM alat WHERE id_katagori=ki.id_katagori AND nama_alat=ki.nama_alat AND kondisi='BAIK' AND status='tersedia') AS stok_fisik
        FROM keranjang_item ki
        JOIN katagori k ON ki.id_katagori = k.id_katagori
        WHERE ki.id_keranjang = ?
        ORDER BY ki.created_at ASC
    ");
    $stmtI->execute([$id_keranjang]);
    $items = $stmtI->fetchAll(PDO::FETCH_ASSOC);
}

$flash_success = $_SESSION['flash_success'] ?? '';
$flash_error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$pageTitle    = "Keranjang Saya";
$pageSubtitle = "Pilih alat, lalu pinjam atau booking sekaligus";
$extraHead    = <<<HTML
<style>
.keranjang-wrap { max-width:860px; margin:0 auto; }

/* Hero */
.k-hero {
  background: linear-gradient(135deg,#7c3aed 0%,#6d28d9 55%,#4c1d95 100%);
  border-radius: var(--radius-xl);
  padding: 28px 32px;
  display: flex; align-items: center; gap: 20px;
  margin-bottom: 24px; position: relative; overflow: hidden;
}
.k-hero::before { content:''; position:absolute; top:-50px; right:-50px; width:200px; height:200px; border-radius:50%; background:rgba(255,255,255,0.06); }
.k-hero-icon { width:56px; height:56px; background:rgba(255,255,255,0.15); border-radius:var(--radius-lg); display:flex; align-items:center; justify-content:center; font-size:26px; flex-shrink:0; }
.k-hero-title { font-size:20px; font-weight:700; color:#fff; margin:0 0 4px; }
.k-hero-sub { font-size:13px; color:rgba(255,255,255,0.7); margin:0; }
.k-badge { background:rgba(255,255,255,0.2); border:1px solid rgba(255,255,255,0.3); color:#fff; font-size:12px; font-weight:700; padding:4px 12px; border-radius:999px; margin-left:auto; flex-shrink:0; white-space:nowrap; }

/* Item list */
.item-card { background:#fff; border-radius:var(--radius-lg); border:2px solid #e5e7eb; padding:18px 20px; margin-bottom:12px; display:flex; align-items:center; gap:16px; transition:border-color 0.2s; }
.item-card:hover { border-color:#7c3aed; }
.item-icon { width:46px; height:46px; background:linear-gradient(135deg,#ede9fe,#ddd6fe); border-radius:var(--radius-md); display:flex; align-items:center; justify-content:center; font-size:20px; color:#7c3aed; flex-shrink:0; }
.item-info { flex:1; min-width:0; }
.item-nama { font-size:14px; font-weight:700; color:#111827; margin:0 0 2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.item-kat { font-size:12px; color:#6b7280; }
.item-stok-ok  { font-size:12px; font-weight:600; color:#059669; background:#f0fdf4; border:1px solid #a7f3d0; border-radius:999px; padding:2px 10px; }
.item-stok-err { font-size:12px; font-weight:600; color:#dc2626; background:#fef2f2; border:1px solid #fecaca; border-radius:999px; padding:2px 10px; }
.item-jumlah { display:flex; align-items:center; gap:8px; }
.item-jumlah input { width:70px; padding:6px 10px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:14px; font-weight:600; text-align:center; }
.item-jumlah input:focus { border-color:#7c3aed; outline:none; }
.item-del { width:34px; height:34px; background:#fef2f2; border:1px solid #fecaca; color:#dc2626; border-radius:var(--radius-md); display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:14px; text-decoration:none; transition:all 0.2s; }
.item-del:hover { background:#fee2e2; }

/* Panel aksi submit */
.submit-panel { background:#fff; border-radius:var(--radius-xl); border:2px solid #e5e7eb; padding:24px; margin-top:20px; }
.submit-panel-title { font-size:14px; font-weight:700; color:#374151; margin-bottom:16px; display:flex; align-items:center; gap:8px; }

.tipe-tabs { display:grid; grid-template-columns:1fr 1fr; border:2px solid #e5e7eb; border-radius:var(--radius-md); overflow:hidden; margin-bottom:18px; }
.tipe-tab input { display:none; }
.tipe-tab-label { display:flex; align-items:center; justify-content:center; gap:8px; padding:11px; cursor:pointer; font-size:13px; font-weight:600; color:#6b7280; background:#fafafa; transition:all 0.2s; }
.tipe-tab input:checked + .tipe-tab-label { background:linear-gradient(135deg,#7c3aed,#6d28d9); color:#fff; }

.field-label { font-size:12px; font-weight:600; color:#374151; margin-bottom:7px; text-transform:uppercase; letter-spacing:0.5px; display:flex; align-items:center; gap:6px; }
.field-input { width:100%; padding:11px 14px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:14px; font-family:inherit; color:#111827; background:#fafafa; transition:all 0.2s; outline:none; box-sizing:border-box; }
.field-input:focus { border-color:#7c3aed; background:#fff; box-shadow:0 0 0 4px rgba(124,58,237,0.08); }
.field-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:16px; }
.field-grid-3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; margin-bottom:16px; }
.field-wrap { margin-bottom:14px; }

/* Panel cek hasil */
.cek-panel { border-radius:var(--radius-md); padding:14px 18px; margin-bottom:16px; display:none; }
.cek-panel.show { display:block; animation:fadeIn 0.2s ease; }
.cek-panel.ok  { background:#f0fdf4; border:1px solid #86efac; }
.cek-panel.err { background:#fef2f2; border:1px solid #fecaca; }
.cek-item-row { display:flex; align-items:center; gap:10px; padding:6px 0; border-bottom:1px solid rgba(0,0,0,0.05); font-size:13px; }
.cek-item-row:last-child { border-bottom:none; }

.btn-cek { width:100%; padding:11px; background:#f5f3ff; color:#7c3aed; border:2px solid #ddd6fe; border-radius:var(--radius-md); font-size:13px; font-weight:700; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; transition:all 0.2s; margin-bottom:14px; }
.btn-cek:hover { background:#ede9fe; }
.btn-pinjam { flex:1; padding:12px; background:linear-gradient(135deg,#059669,#047857); color:#fff; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:700; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; transition:all 0.2s; }
.btn-pinjam:hover { transform:translateY(-1px); box-shadow:0 6px 18px rgba(5,150,105,0.35); }
.btn-booking { flex:1; padding:12px; background:linear-gradient(135deg,#0891b2,#0e7490); color:#fff; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:700; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; transition:all 0.2s; }
.btn-booking:hover { transform:translateY(-1px); box-shadow:0 6px 18px rgba(8,145,178,0.35); }
.btn-actions { display:flex; gap:10px; margin-top:16px; }
.info-limit { font-size:12px; color:#6b7280; background:#f9fafb; border:1px solid #e5e7eb; border-radius:var(--radius-md); padding:10px 14px; margin-bottom:16px; display:flex; align-items:center; gap:8px; }

.btn-tambah { display:inline-flex; align-items:center; gap:8px; padding:10px 20px; background:linear-gradient(135deg,#7c3aed,#6d28d9); color:#fff; border-radius:var(--radius-md); font-size:13px; font-weight:700; text-decoration:none; transition:all 0.2s; }
.btn-tambah:hover { transform:translateY(-1px); box-shadow:0 6px 16px rgba(124,58,237,0.35); }

.empty-keranjang { text-align:center; padding:60px 20px; background:#fff; border-radius:var(--radius-xl); border:2px dashed #e5e7eb; }
.empty-icon { font-size:52px; margin-bottom:14px; color:#d1d5db; }
.empty-title { font-size:17px; font-weight:700; color:#374151; margin-bottom:8px; }
.empty-sub { font-size:13px; color:#9ca3af; margin-bottom:20px; }

@keyframes fadeIn { from{opacity:0;transform:translateY(-4px)} to{opacity:1;transform:translateY(0)} }
</style>
HTML;
include "../../config/layout_user_top.php";
?>

<div class="keranjang-wrap">

<?php if ($flash_success): ?>
  <div class="alert alert-success" data-auto-close>
    <span class="alert-icon"><i class="bi bi-check-circle-fill"></i></span>
    <div><?= htmlspecialchars($flash_success) ?></div>
  </div>
<?php endif; ?>
<?php if ($flash_error): ?>
  <div class="alert alert-danger" data-auto-close>
    <span class="alert-icon"><i class="bi bi-exclamation-triangle-fill"></i></span>
    <div><?= htmlspecialchars($flash_error) ?></div>
  </div>
<?php endif; ?>

<!-- Hero -->
<div class="k-hero">
  <div class="k-hero-icon"><i class="bi bi-cart3"></i></div>
  <div>
    <div class="k-hero-title">Keranjang Pinjam/Booking</div>
    <div class="k-hero-sub">Tambahkan alat ke keranjang, lalu ajukan sekaligus</div>
  </div>
  <div class="k-badge"><i class="bi bi-box-seam"></i> <?= count($items) ?> item</div>
</div>

<?php if (empty($items)): ?>
<!-- Kosong -->
<div class="empty-keranjang">
  <div class="empty-icon"><i class="bi bi-cart-x"></i></div>
  <div class="empty-title">Keranjang Masih Kosong</div>
  <div class="empty-sub">Tambahkan alat dari katalog untuk mulai meminjam atau booking</div>
  <a href="../alat/list.php" class="btn-tambah"><i class="bi bi-plus-circle"></i> Lihat Katalog Alat</a>
</div>

<?php else: ?>

<!-- Daftar Item -->
<div id="itemList">
<?php foreach ($items as $item): ?>
<div class="item-card" id="item-<?= $item['id_item'] ?>">
  <div class="item-icon"><i class="bi bi-box-seam-fill"></i></div>
  <div class="item-info">
    <div class="item-nama"><?= htmlspecialchars($item['nama_alat']) ?></div>
    <div class="item-kat"><?= htmlspecialchars($item['nm_katagori']) ?></div>
  </div>
  <span class="<?= $item['stok_fisik'] > 0 ? 'item-stok-ok' : 'item-stok-err' ?>">
    Stok fisik: <?= $item['stok_fisik'] ?>
  </span>
  <!-- Update jumlah -->
  <form method="POST" action="update_item.php" style="display:contents;">
    <?= csrfField() ?>
    <input type="hidden" name="id_item" value="<?= $item['id_item'] ?>">
    <div class="item-jumlah">
      <input type="number" name="jumlah" value="<?= $item['jumlah'] ?>" min="1" max="<?= $item['stok_fisik'] ?>"
             onchange="this.form.submit()" title="Ubah jumlah">
    </div>
  </form>
  <a href="hapus_item.php?id_item=<?= $item['id_item'] ?>" class="item-del" title="Hapus"
     onclick="return confirm('Hapus alat ini dari keranjang?')">
    <i class="bi bi-trash3"></i>
  </a>
</div>
<?php endforeach; ?>
</div>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
  <a href="../alat/list.php" class="btn-tambah"><i class="bi bi-plus-circle"></i> Tambah Alat Lagi</a>
  <a href="hapus_semua.php?id_keranjang=<?= $id_keranjang ?>" style="font-size:13px;color:#dc2626;text-decoration:none;"
     onclick="return confirm('Kosongkan semua keranjang?')"><i class="bi bi-trash3"></i> Kosongkan</a>
</div>

<!-- Panel Submit -->
<div class="submit-panel">
  <div class="submit-panel-title"><i class="bi bi-send-fill" style="color:#7c3aed;"></i> Ajukan Peminjaman / Booking</div>

  <div class="info-limit">
    <i class="bi bi-info-circle-fill" style="color:#6b7280;flex-shrink:0;"></i>
    <span><strong>Batas maksimal:</strong> Durasi peminjaman/booking tidak boleh lebih dari <strong>7 hari</strong>.</span>
  </div>

  <!-- Tab tipe -->
  <div class="tipe-tabs" id="tipeTabs">
    <label class="tipe-tab">
      <input type="radio" name="ui_tipe" value="PINJAM" checked onchange="switchTipe()">
      <span class="tipe-tab-label"><i class="bi bi-box-arrow-in-right"></i> Pinjam Langsung</span>
    </label>
    <label class="tipe-tab">
      <input type="radio" name="ui_tipe" value="BOOKING" onchange="switchTipe()">
      <span class="tipe-tab-label"><i class="bi bi-calendar-event"></i> Booking Jadwal</span>
    </label>
  </div>

  <!-- ====== FORM PINJAM ====== -->
  <form method="POST" action="proses_pinjam.php" id="formPinjam">
    <?= csrfField() ?>
    <input type="hidden" name="id_keranjang" value="<?= $id_keranjang ?>">

    <div class="field-wrap">
      <div class="field-label"><i class="bi bi-clock"></i> Tipe Durasi</div>
      <div class="tipe-tabs" style="margin-bottom:0;">
        <label class="tipe-tab">
          <input type="radio" name="tipe_durasi" value="JAM" checked onchange="updateEstimasi()">
          <span class="tipe-tab-label"><i class="bi bi-clock"></i> Per Jam</span>
        </label>
        <label class="tipe-tab">
          <input type="radio" name="tipe_durasi" value="HARI" onchange="updateEstimasi()">
          <span class="tipe-tab-label"><i class="bi bi-sun"></i> Per Hari</span>
        </label>
      </div>
    </div>

    <div class="field-wrap">
      <div class="field-label"><i class="bi bi-hourglass-split"></i> Durasi <span id="pinjamSatuan">Jam</span></div>
      <input type="number" name="durasi" id="pinjamDurasi" class="field-input" min="1" max="168" value="1"
             onchange="updateEstimasi()" oninput="updateEstimasi()">
    </div>

    <div style="background:#f9fafb;border:2px solid #e5e7eb;border-radius:var(--radius-md);padding:13px 16px;margin-bottom:16px;">
      <div style="font-size:11px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px;"><i class="bi bi-clock-history"></i> Estimasi Waktu</div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
        <div><div style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase;">Mulai</div><div id="estMulai" style="font-size:13px;font-weight:700;color:#111827;font-family:'JetBrains Mono',monospace;margin-top:2px;">—</div></div>
        <div><div style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase;">Selesai</div><div id="estSelesai" style="font-size:13px;font-weight:700;color:#111827;font-family:'JetBrains Mono',monospace;margin-top:2px;">—</div></div>
      </div>
    </div>

    <!-- Hasil cek stok pinjam -->
    <div class="cek-panel" id="cekPinjamPanel"></div>
    <button type="button" class="btn-cek" onclick="cekStokPinjam()"><i class="bi bi-search"></i> Cek Ketersediaan Stok</button>

    <div class="btn-actions">
      <button type="submit" class="btn-pinjam"><i class="bi bi-send-fill"></i> Ajukan Peminjaman</button>
    </div>
  </form>

  <!-- ====== FORM BOOKING ====== -->
  <form method="POST" action="proses_booking.php" id="formBooking" style="display:none;">
    <?= csrfField() ?>
    <input type="hidden" name="id_keranjang" value="<?= $id_keranjang ?>">

    <div class="field-wrap">
      <div class="field-label"><i class="bi bi-clock"></i> Tipe Durasi</div>
      <div class="tipe-tabs" style="margin-bottom:0;">
        <label class="tipe-tab">
          <input type="radio" name="tipe_durasi" value="HARI" checked onchange="switchBookingTipe()">
          <span class="tipe-tab-label"><i class="bi bi-sun"></i> Per Hari</span>
        </label>
        <label class="tipe-tab">
          <input type="radio" name="tipe_durasi" value="JAM" onchange="switchBookingTipe()">
          <span class="tipe-tab-label"><i class="bi bi-clock"></i> Per Jam</span>
        </label>
      </div>
    </div>

    <!-- Input HARI -->
    <div id="bInputHari" class="field-grid-2">
      <div class="field-wrap">
        <div class="field-label"><i class="bi bi-calendar-date"></i> Tanggal Mulai</div>
        <input type="date" name="tgl_mulai" id="bTglMulai" class="field-input" onchange="updateCekBookingBtn()">
      </div>
      <div class="field-wrap">
        <div class="field-label"><i class="bi bi-calendar-check"></i> Tanggal Selesai</div>
        <input type="date" name="tgl_selesai" id="bTglSelesai" class="field-input" onchange="validateMaxHari(); updateCekBookingBtn()">
      </div>
    </div>
    <div id="bMaxHariWarn" style="display:none;font-size:12px;color:#dc2626;margin:-8px 0 12px;"><i class="bi bi-exclamation-triangle-fill"></i> Maksimal 7 hari</div>

    <!-- Input JAM -->
    <div id="bInputJam" style="display:none;">
      <div class="field-grid-3">
        <div class="field-wrap">
          <div class="field-label"><i class="bi bi-calendar3"></i> Tanggal</div>
          <input type="date" name="tgl_jam" id="bTglJam" class="field-input" onchange="updateCekBookingBtn()">
        </div>
        <div class="field-wrap">
          <div class="field-label"><i class="bi bi-clock"></i> Jam Mulai</div>
          <input type="time" name="jam_mulai" id="bJamMulai" class="field-input" onchange="updateCekBookingBtn()">
        </div>
        <div class="field-wrap">
          <div class="field-label"><i class="bi bi-clock-fill"></i> Jam Selesai</div>
          <input type="time" name="jam_selesai" id="bJamSelesai" class="field-input" onchange="validateMaxJam(); updateCekBookingBtn()">
        </div>
      </div>
      <div id="bMaxJamWarn" style="display:none;font-size:12px;color:#dc2626;margin:-8px 0 12px;"><i class="bi bi-exclamation-triangle-fill"></i> Maksimal 168 jam (7 hari)</div>
    </div>

    <!-- Hasil cek stok booking -->
    <div class="cek-panel" id="cekBookingPanel"></div>
    <button type="button" class="btn-cek" onclick="cekStokBooking()"><i class="bi bi-search"></i> Cek Ketersediaan Stok</button>

    <div class="btn-actions">
      <button type="submit" class="btn-booking"><i class="bi bi-calendar-check-fill"></i> Ajukan Booking</button>
    </div>
  </form>
</div>

<?php endif; ?>
</div><!-- /keranjang-wrap -->

<script>
// Switch antara form pinjam dan booking
function switchTipe() {
  const tipe = document.querySelector('input[name=ui_tipe]:checked')?.value || 'PINJAM';
  document.getElementById('formPinjam').style.display  = tipe === 'PINJAM'  ? 'block' : 'none';
  document.getElementById('formBooking').style.display = tipe === 'BOOKING' ? 'block' : 'none';
}

// ─── PINJAM ESTIMASI ─────────────────────────────────────────────────────────
function updateEstimasi() {
  const tipe   = document.querySelector('#formPinjam input[name=tipe_durasi]:checked')?.value || 'JAM';
  const durasi = parseInt(document.getElementById('pinjamDurasi').value) || 1;
  document.getElementById('pinjamSatuan').textContent = tipe === 'JAM' ? 'Jam' : 'Hari';
  const now = new Date();
  const sel = new Date(now);
  if (tipe === 'JAM') sel.setHours(sel.getHours() + durasi);
  else sel.setDate(sel.getDate() + durasi);
  const fmt = d => d.toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'})
                + ' ' + d.toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit'});
  document.getElementById('estMulai').textContent  = fmt(now);
  document.getElementById('estSelesai').textContent = fmt(sel);
}
updateEstimasi();
document.getElementById('pinjamDurasi').addEventListener('input', updateEstimasi);

// ─── BOOKING TIPE SWITCH ─────────────────────────────────────────────────────
function switchBookingTipe() {
  const tipe = document.querySelector('#formBooking input[name=tipe_durasi]:checked')?.value || 'HARI';
  document.getElementById('bInputHari').style.display = tipe === 'HARI' ? '' : 'none';
  document.getElementById('bInputJam').style.display  = tipe === 'JAM'  ? '' : 'none';
}

// Validasi max 7 hari untuk booking hari
function validateMaxHari() {
  const m = document.getElementById('bTglMulai').value;
  const s = document.getElementById('bTglSelesai').value;
  const warn = document.getElementById('bMaxHariWarn');
  if (m && s) {
    const diff = (new Date(s) - new Date(m)) / 86400000;
    warn.style.display = diff > 7 ? '' : 'none';
  }
}
// Validasi max 168 jam untuk booking jam
function validateMaxJam() {
  const t  = document.getElementById('bTglJam').value;
  const jm = document.getElementById('bJamMulai').value;
  const js = document.getElementById('bJamSelesai').value;
  const warn = document.getElementById('bMaxJamWarn');
  if (t && jm && js) {
    const mulai  = new Date(t + 'T' + jm + ':00');
    const selesai= new Date(t + 'T' + js + ':00');
    const diff   = (selesai - mulai) / 3600000;
    warn.style.display = diff > 168 ? '' : 'none';
  }
}
function updateCekBookingBtn() {} // placeholder

// ─── CEK STOK PINJAM ─────────────────────────────────────────────────────────
function cekStokPinjam() {
  const tipe   = document.querySelector('#formPinjam input[name=tipe_durasi]:checked')?.value || 'JAM';
  const durasi = parseInt(document.getElementById('pinjamDurasi').value) || 1;
  const now    = new Date();
  const sel    = new Date(now);
  if (tipe === 'JAM') sel.setHours(sel.getHours() + durasi);
  else sel.setDate(sel.getDate() + durasi);
  const toISO = d => d.toISOString().replace('T',' ').slice(0,19);

  _cekStok(toISO(now), toISO(sel), 'cekPinjamPanel');
}

// ─── CEK STOK BOOKING ────────────────────────────────────────────────────────
function cekStokBooking() {
  const tipe = document.querySelector('#formBooking input[name=tipe_durasi]:checked')?.value || 'HARI';
  let mulai = '', selesai = '';
  if (tipe === 'HARI') {
    const m = document.getElementById('bTglMulai').value;
    const s = document.getElementById('bTglSelesai').value;
    if (!m || !s) { alert('Lengkapi tanggal terlebih dahulu!'); return; }
    mulai   = m + ' 00:00:00';
    selesai = s + ' 23:59:59';
  } else {
    const t  = document.getElementById('bTglJam').value;
    const jm = document.getElementById('bJamMulai').value;
    const js = document.getElementById('bJamSelesai').value;
    if (!t || !jm || !js) { alert('Lengkapi tanggal dan jam!'); return; }
    mulai   = t + ' ' + jm + ':00';
    selesai = t + ' ' + js + ':00';
  }
  _cekStok(mulai, selesai, 'cekBookingPanel');
}

// ─── AJAX Cek Stok ────────────────────────────────────────────────────────────
function _cekStok(mulai, selesai, panelId) {
  const panel = document.getElementById(panelId);
  panel.innerHTML = '<div style="font-size:13px;color:#6b7280;"><i class="bi bi-hourglass-split"></i> Mengecek...</div>';
  panel.className = 'cek-panel show';

  const fd = new FormData();
  fd.append('id_keranjang', '<?= $id_keranjang ?>');
  fd.append('mulai', mulai);
  fd.append('selesai', selesai);

  fetch('cek_ajax.php', { method: 'POST', body: fd })
  .then(r => r.json())
  .then(data => {
    if (data.error) {
      panel.className = 'cek-panel err show';
      panel.innerHTML = `<div style="font-size:13px;font-weight:600;color:#991b1b;"><i class="bi bi-exclamation-triangle-fill"></i> ${data.error}</div>`;
      return;
    }
    let html = '';
    let allOk = true;
    data.items.forEach(it => {
      const ok = it.ok;
      if (!ok) allOk = false;
      html += `<div class="cek-item-row">
        <i class="bi bi-${ok ? 'check-circle-fill' : 'x-circle-fill'}" style="color:${ok ? '#059669' : '#dc2626'};font-size:15px;flex-shrink:0;"></i>
        <div style="flex:1"><strong>${it.nama_alat}</strong></div>
        <div style="font-size:12px;color:#6b7280;">Butuh: <strong>${it.jumlah_minta}</strong></div>
        <div style="font-size:12px;${ok ? 'color:#059669' : 'color:#dc2626'};font-weight:600;">Tersedia: ${it.stok_tersedia}</div>
      </div>`;
    });
    panel.className = `cek-panel ${allOk ? 'ok' : 'err'} show`;
    if (allOk) {
      panel.innerHTML = `<div style="font-size:13px;font-weight:700;color:#166534;margin-bottom:8px;"><i class="bi bi-check-circle-fill"></i> Semua alat tersedia pada jadwal ini!</div>${html}`;
    } else {
      panel.innerHTML = `<div style="font-size:13px;font-weight:700;color:#991b1b;margin-bottom:8px;"><i class="bi bi-exclamation-triangle-fill"></i> Beberapa alat tidak cukup stoknya</div>${html}`;
    }
  })
  .catch(() => {
    panel.className = 'cek-panel err show';
    panel.innerHTML = '<span style="font-size:13px;color:#dc2626;">Gagal menghubungi server.</span>';
  });
}
</script>

<?php include "../../config/layout_bottom.php"; ?>
