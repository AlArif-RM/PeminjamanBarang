<?php
// admin/alat/edit_semua.php
// Edit semua unit dalam satu grup alat sekaligus
// Bisa mengubah: kategori, nama, harga, kondisi, dan status
// Termasuk pilihan status "hilang" yang baru
require_once "../../config/auth_check.php";
requireRole("ADMIN");

// ─── Ambil parameter grup dari URL ────────────────────────────────────────────
$id_katagori  = intval($_GET["id_katagori"]);
$nama_alat  = $_GET["nama_alat"]  ?? "";
$harga_alat = floatval($_GET["harga_alat"]);

$error = "";

// Ambil semua kategori untuk dropdown
$kategori = $pdo->query("SELECT * FROM katagori ORDER BY id_katagori ASC")->fetchAll(PDO::FETCH_ASSOC);

// Hitung jumlah unit yang terdampak
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM alat WHERE id_katagori=? AND nama_alat=? AND harga_alat=?");
$stmtCount->execute([$id_katagori, $nama_alat, $harga_alat]);
$jumlahUnit = (int)$stmtCount->fetchColumn();

// ─── Proses update ────────────────────────────────────────────────────────────
if (isset($_POST["update"])) {
    $id_katagori_baru = intval($_POST["id_katagori"]);
    $nama_baru        = trim($_POST["nama_alat"]);
    $harga_baru       = floatval($_POST["harga_alat"]);
    // Kondisi dan status (opsional – kosong berarti tidak diubah)
    $ubahKondisi      = isset($_POST["ubah_kondisi"]) && $_POST["ubah_kondisi"] === '1';
    $ubahStatus       = isset($_POST["ubah_status"])  && $_POST["ubah_status"]  === '1';
    $kondisi_baru     = $ubahKondisi ? $_POST["kondisi"] : null;
    $status_baru      = $ubahStatus  ? $_POST["status"]  : null;

    // Validasi input wajib
    if ($id_katagori_baru == "" || $nama_baru == "" || $harga_baru <= 0) {
        $error = "Kategori, nama, dan harga wajib diisi!";
    } else {
        // Bangun SET clause dinamis sesuai opsi yang dipilih
        $setParts = ["id_katagori=?", "nama_alat=?", "harga_alat=?"];
        $setParams = [$id_katagori_baru, $nama_baru, $harga_baru];

        if ($ubahKondisi && in_array($kondisi_baru, ['BAIK','RUSAK'])) {
            $setParts[]  = "kondisi=?";
            $setParams[] = $kondisi_baru;
        }
        if ($ubahStatus && in_array($status_baru, ['tersedia','dipinjam','hilang'])) {
            $setParts[]  = "status=?";
            $setParams[] = $status_baru;
        }

        // Parameter WHERE (data lama)
        $whereParams = [$id_katagori, $nama_alat, $harga_alat];

        $update = $pdo->prepare("
            UPDATE alat
            SET " . implode(', ', $setParts) . "
            WHERE id_katagori=? AND nama_alat=? AND harga_alat=?
        ");
        $update->execute(array_merge($setParams, $whereParams));

        $_SESSION["flash"] = "Semua {$jumlahUnit} unit alat berhasil diupdate!";
        header("Location: list.php");
        exit;
    }
}

$pageTitle    = "Edit Semua Alat";
$pageSubtitle = "Perbarui seluruh unit dalam kelompok alat";
$extraHead    = <<<HTML
<style>
.form-hero {
  background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 55%, #2e1065 100%);
  border-radius: var(--radius-xl) var(--radius-xl) 0 0;
  padding: 32px 32px 40px;
  position: relative; overflow: hidden;
}
.form-hero::before { content:''; position:absolute; top:-40px; right:-40px; width:200px; height:200px; border-radius:50%; background:rgba(255,255,255,0.07); }
.form-hero::after  { content:''; position:absolute; bottom:-30px; left:30px; width:120px; height:120px; border-radius:50%; background:rgba(255,255,255,0.04); }
.form-hero-badge { display:inline-flex; align-items:center; gap:6px; background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); border-radius:var(--radius-full); padding:4px 12px; font-size:11px; font-weight:600; color:rgba(255,255,255,0.85); margin-bottom:14px; letter-spacing:0.5px; position:relative; z-index:1; }
.form-hero-icon { width:64px; height:64px; background:rgba(255,255,255,0.15); border-radius:var(--radius-lg); display:flex; align-items:center; justify-content:center; font-size:28px; margin-bottom:16px; backdrop-filter:blur(8px); border:1px solid rgba(255,255,255,0.2); position:relative; z-index:1; }
.form-hero-title { font-size:22px; font-weight:700; color:#fff; margin:0 0 4px; position:relative; z-index:1; }
.form-hero-sub   { font-size:13px; color:rgba(255,255,255,0.7); margin:0; position:relative; z-index:1; }
.impact-banner { display:flex; align-items:center; gap:12px; background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); border-radius:var(--radius-md); padding:12px 16px; margin-top:16px; position:relative; z-index:1; }
.impact-count { font-size:28px; font-weight:900; color:#fff; line-height:1; }
.impact-label { font-size:12px; color:rgba(255,255,255,0.7); }
.form-premium { background:#fff; border-radius:0 0 var(--radius-xl) var(--radius-xl); padding:32px; box-shadow:var(--shadow-xl); }
.warning-box { display:flex; align-items:flex-start; gap:12px; padding:14px 18px; background:#fffbeb; border:1px solid #fde68a; border-left:4px solid #f59e0b; border-radius:var(--radius-md); margin-bottom:24px; font-size:13px; color:#92400e; }
.field-wrap { margin-bottom:22px; }
.field-label { display:flex; align-items:center; gap:8px; font-size:12px; font-weight:600; color:#374151; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.6px; }
.field-label-icon { width:22px; height:22px; background:#ede9fe; border-radius:6px; display:flex; align-items:center; justify-content:center; color:#7c3aed; font-size:11px; }
.required-dot { width:6px; height:6px; background:var(--danger); border-radius:50%; margin-left:auto; }
.field-input { width:100%; padding:12px 16px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:14px; font-family:inherit; color:#111827; background:#fafafa; transition:all 0.2s; outline:none; box-sizing:border-box; }
.field-input:focus { border-color:#7c3aed; background:#fff; box-shadow:0 0 0 4px rgba(124,58,237,0.08); }
.price-wrap { position:relative; }
.price-prefix { position:absolute; left:14px; top:50%; transform:translateY(-50%); font-size:13px; font-weight:600; color:#6b7280; pointer-events:none; }
.price-input { padding-left:44px !important; }
.price-formatted { font-size:12px; color:#7c3aed; margin-top:6px; font-weight:600; min-height:18px; }
.toggle-section { background:#f9fafb; border:1px solid #e5e7eb; border-radius:var(--radius-md); padding:16px; margin-bottom:22px; }
.toggle-header { display:flex; align-items:center; gap:10px; font-size:13px; font-weight:700; color:#374151; margin-bottom:0; cursor:pointer; }
.toggle-body { margin-top:14px; display:none; }
.toggle-body.active { display:block; }
/* Option cards untuk kondisi & status */
.option-grid { display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px; }
.option-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.option-card input[type=radio] { display:none; }
.option-card-label { display:flex; align-items:center; gap:10px; padding:12px 14px; border:2px solid #e5e7eb; border-radius:var(--radius-md); cursor:pointer; transition:all 0.2s; background:#fafafa; }
.option-card-label:hover { border-color:#9ca3af; }
.option-card input:checked + .option-card-label { border-color:#7c3aed; background:#f5f3ff; box-shadow:0 0 0 3px rgba(124,58,237,0.1); }
.option-icon { width:30px; height:30px; border-radius:var(--radius-xs); display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.form-actions { display:flex; gap:12px; margin-top:28px; padding-top:24px; border-top:2px solid #f3f4f6; }
.btn-submit { flex:1; padding:13px 24px; background:linear-gradient(135deg,#7c3aed,#5b21b6); color:#fff; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:700; cursor:pointer; transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:8px; }
.btn-submit:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(124,58,237,0.35); }
.btn-cancel { padding:13px 20px; background:#f3f4f6; color:#6b7280; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; transition:all 0.2s; display:flex; align-items:center; gap:7px; white-space:nowrap; }
.btn-cancel:hover { background:#e5e7eb; color:#374151; }
.alert-premium { display:flex; align-items:flex-start; gap:12px; padding:14px 18px; background:#fef2f2; border:1px solid #fecaca; border-left:4px solid var(--danger); border-radius:var(--radius-md); margin-bottom:20px; font-size:13.5px; color:#991b1b; }
.form-container { animation:slideUp 0.4s cubic-bezier(.16,1,.3,1) both; }
@keyframes slideUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
</style>
HTML;
include "../../config/layout_admin_top.php";
?>

<div class="form-container" style="max-width:660px; margin:0 auto;">

<?php if ($error != ""): ?>
  <div class="alert-premium">
    <i class="bi bi-exclamation-triangle-fill" style="font-size:16px;flex-shrink:0;margin-top:2px;"></i>
    <span><?= htmlspecialchars($error) ?></span>
  </div>
<?php endif; ?>

<div>
  <!-- Hero Header -->
  <div class="form-hero">
    <div class="form-hero-badge"><i class="bi bi-pencil-square"></i> EDIT MASSAL</div>
    <div class="form-hero-icon"><i class="bi bi-boxes"></i></div>
    <h2 class="form-hero-title">Edit Semua Alat</h2>
    <p class="form-hero-sub">Perubahan diterapkan ke seluruh unit dalam kelompok ini</p>
    <div class="impact-banner">
      <div class="impact-count"><?= $jumlahUnit ?></div>
      <div>
        <div style="font-size:13px;font-weight:700;color:#fff;">Unit akan diperbarui</div>
        <div class="impact-label"><?= htmlspecialchars($nama_alat) ?></div>
      </div>
    </div>
  </div>

  <div class="form-premium">

    <div class="warning-box">
      <i class="bi bi-exclamation-triangle-fill" style="font-size:16px;flex-shrink:0;margin-top:1px;color:#f59e0b;"></i>
      <div>
        <div style="font-weight:700;margin-bottom:2px;">Perhatian: Perubahan Massal</div>
        <div>Semua <strong><?= $jumlahUnit ?> unit</strong> alat
        <strong><?= htmlspecialchars($nama_alat) ?></strong> akan diperbarui serentak.</div>
      </div>
    </div>

    <form method="POST">

      <!-- Pilih Kategori -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-tags-fill"></i></span>
          Kategori
          <span class="required-dot"></span>
        </div>
        <select name="id_katagori" class="field-input" required>
          <?php foreach ($kategori as $k): ?>
            <option value="<?= $k["id_katagori"] ?>"
              <?= ($k["id_katagori"] == $id_katagori) ? "selected" : "" ?>>
              <?= htmlspecialchars($k["nm_katagori"] ?? $k["nama"] ?? $k["katagori"]) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Nama Alat -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-box-fill"></i></span>
          Nama Alat
          <span class="required-dot"></span>
        </div>
        <input type="text" name="nama_alat" class="field-input"
               value="<?= htmlspecialchars($nama_alat) ?>" required>
      </div>

      <!-- Harga -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-currency-dollar"></i></span>
          Harga per Unit
          <span class="required-dot"></span>
        </div>
        <div class="price-wrap">
          <span class="price-prefix">Rp</span>
          <input type="number" name="harga_alat" id="hargaInput"
                 class="field-input price-input"
                 value="<?= $harga_alat ?>" min="0" required>
        </div>
        <div class="price-formatted" id="hargaFormatted">
          <?= $harga_alat > 0 ? '≈ Rp ' . number_format($harga_alat, 0, ',', '.') : '' ?>
        </div>
      </div>

      <!-- ─── Ubah Kondisi (opsional, pakai toggle) ──────────────────── -->
      <div class="toggle-section">
        <label class="toggle-header">
          <input type="checkbox" name="ubah_kondisi" value="1" id="cbKondisi"
                 onchange="toggleSection('sectionKondisi', this.checked)"
                 style="width:16px;height:16px;">
          <i class="bi bi-heart-pulse-fill" style="color:#7c3aed;"></i>
          Ubah Kondisi Semua Unit (opsional)
        </label>
        <div class="toggle-body" id="sectionKondisi">
          <div class="option-grid-2" style="margin-top:8px;">
            <label class="option-card">
              <input type="radio" name="kondisi" value="BAIK">
              <span class="option-card-label">
                <span class="option-icon" style="background:#dcfce7;">
                  <i class="bi bi-check-circle-fill" style="color:#16a34a;font-size:14px;"></i>
                </span>
                <div>
                  <div style="font-size:13px;font-weight:700;color:#166534;">BAIK</div>
                  <div style="font-size:11px;color:#16a34a;">Siap digunakan</div>
                </div>
              </span>
            </label>
            <label class="option-card">
              <input type="radio" name="kondisi" value="RUSAK">
              <span class="option-card-label">
                <span class="option-icon" style="background:#fee2e2;">
                  <i class="bi bi-x-circle-fill" style="color:#dc2626;font-size:14px;"></i>
                </span>
                <div>
                  <div style="font-size:13px;font-weight:700;color:#991b1b;">RUSAK</div>
                  <div style="font-size:11px;color:#dc2626;">Perlu perbaikan</div>
                </div>
              </span>
            </label>
          </div>
        </div>
      </div>

      <!-- ─── Ubah Status (opsional, pakai toggle) ───────────────────── -->
      <div class="toggle-section">
        <label class="toggle-header">
          <input type="checkbox" name="ubah_status" value="1" id="cbStatus"
                 onchange="toggleSection('sectionStatus', this.checked)"
                 style="width:16px;height:16px;">
          <i class="bi bi-toggles" style="color:#7c3aed;"></i>
          Ubah Status Semua Unit (opsional)
        </label>
        <div class="toggle-body" id="sectionStatus">
          <div class="option-grid" style="margin-top:8px;">
            <label class="option-card">
              <input type="radio" name="status" value="tersedia">
              <span class="option-card-label">
                <span class="option-icon" style="background:#dbeafe;">
                  <i class="bi bi-box-seam-fill" style="color:#2563eb;font-size:13px;"></i>
                </span>
                <div>
                  <div style="font-size:12px;font-weight:700;color:#1d4ed8;">Tersedia</div>
                  <div style="font-size:10px;color:#3b82f6;">Bisa dipinjam</div>
                </div>
              </span>
            </label>
            <label class="option-card">
              <input type="radio" name="status" value="dipinjam">
              <span class="option-card-label">
                <span class="option-icon" style="background:#fef3c7;">
                  <i class="bi bi-person-fill" style="color:#d97706;font-size:13px;"></i>
                </span>
                <div>
                  <div style="font-size:12px;font-weight:700;color:#b45309;">Dipinjam</div>
                  <div style="font-size:10px;color:#d97706;">Sedang dipakai</div>
                </div>
              </span>
            </label>
            <!-- Pilihan status HILANG yang baru -->
            <label class="option-card">
              <input type="radio" name="status" value="hilang">
              <span class="option-card-label">
                <span class="option-icon" style="background:#f3f4f6;">
                  <i class="bi bi-exclamation-triangle-fill" style="color:#374151;font-size:13px;"></i>
                </span>
                <div>
                  <div style="font-size:12px;font-weight:700;color:#111827;">Hilang</div>
                  <div style="font-size:10px;color:#6b7280;">Tidak ditemukan</div>
                </div>
              </span>
            </label>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <a href="detail.php?id_katagori=<?= $id_katagori ?>&nama_alat=<?= urlencode($nama_alat) ?>&harga_alat=<?= $harga_alat ?>"
           class="btn-cancel">
          <i class="bi bi-arrow-left"></i> Batal
        </a>
        <button type="submit" name="update" class="btn-submit">
          <i class="bi bi-save-fill"></i> Update <?= $jumlahUnit ?> Unit
        </button>
      </div>
    </form>
  </div>
</div>
</div>

<script>
// ─── Format harga ke Rupiah ───────────────────────────────────────────────────
const hargaInput     = document.getElementById('hargaInput');
const hargaFormatted = document.getElementById('hargaFormatted');
hargaInput.addEventListener('input', () => {
    const v = parseInt(hargaInput.value);
    hargaFormatted.textContent = !isNaN(v) && v > 0
        ? '≈ Rp ' + v.toLocaleString('id-ID') : '';
});

// ─── Toggle tampil/sembunyikan section kondisi/status ────────────────────────
function toggleSection(id, show) {
    const el = document.getElementById(id);
    if (el) el.classList.toggle('active', show);
}
</script>

<?php include "../../config/layout_bottom.php"; ?>
