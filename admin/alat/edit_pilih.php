<?php
// admin/alat/edit_pilih.php
// Edit kondisi dan status alat-alat yang dipilih (dari session)
// Ditambahkan: opsi status "hilang" dan tampilan lebih informatif
require_once "../../config/auth_check.php";
requireRole("ADMIN");

// ─── Validasi: harus ada pilihan di session ───────────────────────────────────
if (!isset($_SESSION["selected_alat"]) || count($_SESSION["selected_alat"]) == 0) {
    die("Tidak ada alat yang dipilih!");
}

$id_alat = $_SESSION["selected_alat"];
$error     = "";

// Ambil data alat yang dipilih beserta nama kategorinya
$placeholders = implode(",", array_fill(0, count($id_alat), "?"));
$stmt = $pdo->prepare("
    SELECT b.*, k.nm_katagori
    FROM alat b
    LEFT JOIN katagori k ON b.id_katagori = k.id_katagori
    WHERE b.id_alat IN ({$placeholders})
");
$stmt->execute($id_alat);
$dataAlat = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Proses form update ───────────────────────────────────────────────────────
if (isset($_POST["update_pilih"])) {
    $kondisi = $_POST["kondisi"] ?? '';
    $status  = $_POST["status"]  ?? '';

    if ($kondisi == "" || $status == "") {
        $error = "Kondisi dan status wajib dipilih!";
    } else {
        // Update semua alat yang terpilih
        $update = $pdo->prepare("
            UPDATE alat SET kondisi=?, status=?
            WHERE id_alat IN ({$placeholders})
        ");
        $update->execute(array_merge([$kondisi, $status], $id_alat));

        // Hapus sesi pilihan setelah berhasil
        unset($_SESSION["selected_alat"]);

        $_SESSION["flash"] = "Berhasil memperbarui " . count($id_alat) . " alat!";
        header("Location: list.php");
        exit;
    }
}

$pageTitle    = "Edit Alat Pilihan";
$pageSubtitle = "Perbarui kondisi & status alat yang dipilih";
$extraHead    = <<<HTML
<style>
.form-hero {
  background: linear-gradient(135deg, #0369a1 0%, #075985 55%, #0c4a6e 100%);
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
.count-pill { display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.25); border-radius:var(--radius-full); padding:8px 16px; margin-top:14px; position:relative; z-index:1; }
.count-num  { font-size:20px; font-weight:900; color:#fff; font-family:monospace; }
.count-label{ font-size:12px; color:rgba(255,255,255,0.7); }
.form-premium { background:#fff; border-radius:0 0 var(--radius-xl) var(--radius-xl); padding:32px; box-shadow:var(--shadow-xl); }
.field-wrap { margin-bottom:22px; }
.field-label { display:flex; align-items:center; gap:8px; font-size:12px; font-weight:600; color:#374151; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.6px; }
.field-label-icon { width:22px; height:22px; background:#e0f2fe; border-radius:6px; display:flex; align-items:center; justify-content:center; color:#0369a1; font-size:11px; }
.required-dot { width:6px; height:6px; background:var(--danger); border-radius:50%; margin-left:auto; }
/* Option cards */
.option-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.option-grid-3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px; }
.option-card input[type=radio] { display:none; }
.option-card-label { display:flex; align-items:center; gap:10px; padding:12px 14px; border:2px solid #e5e7eb; border-radius:var(--radius-md); cursor:pointer; transition:all 0.2s; background:#fafafa; }
.option-card-label:hover { border-color:#9ca3af; }
.option-card input:checked + .option-card-label { border-color:#0369a1; background:#f0f9ff; box-shadow:0 0 0 3px rgba(3,105,161,0.1); }
.option-icon { width:32px; height:32px; border-radius:var(--radius-sm); display:flex; align-items:center; justify-content:center; flex-shrink:0; }
/* Tabel konfirmasi */
.tbl-custom { width:100%; border-collapse:collapse; font-size:13.5px; }
.tbl-custom thead th { background:#f8fafc; color:#64748b; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; padding:10px 12px; border-bottom:2px solid #e2e8f0; }
.tbl-custom tbody td { padding:10px 12px; border-bottom:1px solid #f1f5f9; }
.tbl-custom tbody tr:hover { background:#f8fafc; }
.tbl-custom tbody tr:last-child td { border-bottom:none; }
.section-title { font-size:13px; font-weight:700; color:#374151; margin:24px 0 12px; display:flex; align-items:center; gap:8px; }
.form-divider { height:1px; background:#e5e7eb; margin:24px 0; }
.form-actions { display:flex; gap:12px; margin-top:28px; padding-top:24px; border-top:2px solid #f3f4f6; }
.btn-submit { flex:1; padding:13px 24px; background:linear-gradient(135deg,#0369a1,#075985); color:#fff; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:700; cursor:pointer; transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:8px; }
.btn-submit:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(3,105,161,0.35); }
.btn-cancel { padding:13px 20px; background:#f3f4f6; color:#6b7280; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; transition:all 0.2s; display:flex; align-items:center; gap:7px; white-space:nowrap; }
.btn-cancel:hover { background:#e5e7eb; color:#374151; }
.alert-premium { display:flex; align-items:flex-start; gap:12px; padding:14px 18px; background:#fef2f2; border:1px solid #fecaca; border-left:4px solid var(--danger); border-radius:var(--radius-md); margin-bottom:20px; font-size:13.5px; color:#991b1b; }
.form-container { animation:slideUp 0.4s cubic-bezier(.16,1,.3,1) both; }
@keyframes slideUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
/* Status cards scrollable di mobile */
.option-grid-2, .option-grid-3 {
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
  padding-bottom: 4px;
}
.option-grid-2 { display: flex; flex-wrap: nowrap; gap: 10px; }
.option-grid-3 { display: flex; flex-wrap: nowrap; gap: 10px; }
.option-card { flex: 0 0 auto; min-width: 120px; }
.option-card-label { min-width: 110px; }
@media (min-width: 600px) {
  .option-grid-2 { flex-wrap: wrap; }
  .option-grid-3 { flex-wrap: wrap; }
  .option-card { flex: 1; min-width: 0; }
}

</style>
HTML;
include "../../config/layout_admin_top.php";
?>

<div class="form-container" style="max-width:700px; margin:0 auto;">

<?php if ($error != ""): ?>
  <div class="alert-premium">
    <i class="bi bi-exclamation-triangle-fill" style="font-size:16px;flex-shrink:0;margin-top:2px;"></i>
    <span><?= htmlspecialchars($error) ?></span>
  </div>
<?php endif; ?>

<div>
  <!-- Hero Header -->
  <div class="form-hero">
    <div class="form-hero-badge"><i class="bi bi-check2-square"></i> EDIT PILIHAN</div>
    <div class="form-hero-icon"><i class="bi bi-pencil-square"></i></div>
    <h2 class="form-hero-title">Edit Alat Pilihan</h2>
    <p class="form-hero-sub">Atur kondisi & status untuk semua alat yang dipilih</p>
    <div class="count-pill">
      <span class="count-num"><?= count($dataAlat) ?></span>
      <span class="count-label">Unit akan diperbarui</span>
    </div>
  </div>

  <div class="form-premium">
    <form method="POST">

      <!-- Pilihan Kondisi -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-heart-pulse-fill"></i></span>
          Kondisi Baru
          <span class="required-dot"></span>
        </div>
        <div class="option-grid-2">
          <label class="option-card">
            <input type="radio" name="kondisi" value="BAIK" required>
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

      <!-- Pilihan Status (termasuk Hilang) -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-toggles"></i></span>
          Status Baru
          <span class="required-dot"></span>
        </div>
        <div class="option-grid-3">
          <label class="option-card">
            <input type="radio" name="status" value="tersedia" required>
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
          <!-- Status HILANG — tambahan baru -->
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

      <div class="form-divider"></div>

      <!-- Tabel konfirmasi alat yang akan diperbarui -->
      <div class="section-title">
        <i class="bi bi-list-check" style="color:#0369a1;"></i>
        Daftar Alat yang Akan Diperbarui
      </div>

      <div style="border-radius:var(--radius-md);overflow:hidden;border:1px solid #e2e8f0;">
        <table class="tbl-custom">
          <thead>
            <tr>
              <th>#</th>
              <th>ID</th>
              <th>Nama Alat</th>
              <th>Kondisi Saat Ini</th>
              <th>Status Saat Ini</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dataAlat as $i => $b): ?>
            <tr>
              <td style="color:#9ca3af;font-size:12px;"><?= $i + 1 ?></td>
              <td style="font-family:monospace;font-size:12px;color:#6b7280;">#<?= (int)$b['id_alat'] ?></td>
              <td>
                <div style="font-weight:600;color:#1e293b;"><?= htmlspecialchars($b['nama_alat']) ?></div>
                <div style="font-size:11px;color:#9ca3af;"><?= htmlspecialchars($b['nm_katagori'] ?? '-') ?></div>
              </td>
              <td>
                <?php
                $kBg = $b['kondisi'] === 'BAIK' ? 'background:#dcfce7;color:#166534;' : 'background:#fee2e2;color:#991b1b;';
                ?>
                <span style="display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:99px;font-size:11px;font-weight:700;<?= $kBg ?>">
                  <?= $b['kondisi'] === 'BAIK' ? '✓' : '✗' ?> <?= htmlspecialchars($b['kondisi']) ?>
                </span>
              </td>
              <td>
                <?php
                $sBg = match($b['status']) {
                    'tersedia' => 'background:#dbeafe;color:#1d4ed8;',
                    'dipinjam' => 'background:#fef3c7;color:#b45309;',
                    'hilang'   => 'background:#f3f4f6;color:#374151;',
                    default    => 'background:#f3f4f6;color:#6b7280;'
                };
                ?>
                <span style="display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:99px;font-size:11px;font-weight:700;<?= $sBg ?>">
                  <?= htmlspecialchars($b['status']) ?>
                </span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Tombol aksi -->
      <div class="form-actions">
        <a href="list.php" class="btn-cancel"><i class="bi bi-arrow-left"></i> Batal</a>
        <button type="submit" name="update_pilih" class="btn-submit">
          <i class="bi bi-save-fill"></i> Update <?= count($dataAlat) ?> Alat
        </button>
      </div>
    </form>
  </div>
</div>
</div>

<?php include "../../config/layout_bottom.php"; ?>
