<?php
// petugas/denda/pembayaran.php
require_once "../../config/auth_check.php";
requireRole("PETUGAS");

if (!isset($_GET["id"])) die("ID Denda tidak ditemukan.");
$id_denda = (int)$_GET["id"];

$sql = "
SELECT d.*, p.id_user FROM denda d
JOIN detail_peminjaman dp ON d.id_detail = dp.id_detail
JOIN peminjaman p ON dp.id_peminjaman = p.id_peminjaman
WHERE d.id_denda = ?
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id_denda]);
$denda = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$denda) die("Data denda tidak ditemukan.");
if ($denda["status"] == "LUNAS") die("Denda sudah lunas.");

$uploadDir = "../../upload/bukti_denda/";
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

$error = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    requireCsrfToken();
    $jumlah_bayar = (float)($_POST["jumlah_bayar"] ?? 0);
    $metode       = $_POST["metode"] ?? "CASH";
    $buktiFile    = null;

    if ($jumlah_bayar < (float)$denda["jumlah_denda"]) {
        $error = "Jumlah bayar kurang dari total denda!";
    } else {
        if ($metode != "CASH") {
            if (!empty($_FILES["bukti"]["name"]) && is_uploaded_file($_FILES["bukti"]["tmp_name"])) {
                $allowedMime = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/gif' => 'gif'
                ];
                $maxSize = 5 * 1024 * 1024;

                if (($_FILES["bukti"]["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    $error = "Upload bukti tidak valid!";
                } elseif (($_FILES["bukti"]["size"] ?? 0) > $maxSize) {
                    $error = "Ukuran bukti maksimal 5MB!";
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($_FILES["bukti"]["tmp_name"]);
                    if (!isset($allowedMime[$mime])) {
                        $error = "Tipe file bukti tidak diizinkan!";
                    } else {
                        $namaFile = bin2hex(random_bytes(16)) . "." . $allowedMime[$mime];
                        $target = $uploadDir . $namaFile;
                        if (move_uploaded_file($_FILES["bukti"]["tmp_name"], $target)) {
                            $buktiFile = $namaFile;
                        } else {
                            $error = "Gagal upload bukti!";
                        }
                    }
                }
            } else {
                $error = "Bukti pembayaran wajib diupload!";
            }
        }

        if (!$error) {
            try {
                $call = $pdo->prepare("CALL sp_bayar_denda(?, ?, ?, ?, ?)");
                $call->execute([$id_denda, $_SESSION["id_user"], $jumlah_bayar, $metode, $buktiFile]);
                header("Location: detail.php?id=" . $id_denda);
                exit;
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = "Terjadi kesalahan sistem. Silakan coba lagi.";
            }
        }
    }
}

$jumlahDenda = (float)$denda["jumlah_denda"];

$pageTitle    = "Pembayaran Denda #" . $id_denda;
$pageSubtitle = "Konfirmasi pembayaran denda";
$extraHead    = <<<HTML
<style>
/* ── Centering wrapper ─────────────────────────────────── */
.form-container {
  max-width: 560px;
  margin: 0 auto;
  animation: slideUp 0.4s cubic-bezier(.16,1,.3,1) both;
}
@keyframes slideUp {
  from { opacity:0; transform:translateY(24px); }
  to   { opacity:1; transform:translateY(0); }
}

/* ── Hero header ───────────────────────────────────────── */
.form-hero {
  background: linear-gradient(135deg, #dc2626 0%, #b91c1c 55%, #7f1d1d 100%);
  border-radius: var(--radius-xl) var(--radius-xl) 0 0;
  padding: 32px 32px 40px;
  position: relative; overflow: hidden;
}
.form-hero::before {
  content:''; position:absolute; top:-40px; right:-40px;
  width:200px; height:200px; border-radius:50%;
  background:rgba(255,255,255,0.07);
}
.form-hero::after {
  content:''; position:absolute; bottom:-30px; left:30px;
  width:120px; height:120px; border-radius:50%;
  background:rgba(255,255,255,0.04);
}
.form-hero-badge {
  display:inline-flex; align-items:center; gap:6px;
  background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.25);
  border-radius:var(--radius-full); padding:5px 14px;
  font-size:11px; font-weight:700; color:#fff;
  margin-bottom:14px; letter-spacing:0.5px; position:relative; z-index:1;
}
.form-hero-badge i { font-size:12px; }
.form-hero-icon {
  width:60px; height:60px; background:rgba(255,255,255,0.18);
  border-radius:var(--radius-lg); display:flex; align-items:center; justify-content:center;
  font-size:26px; margin-bottom:14px; color:#fff;
  border:1.5px solid rgba(255,255,255,0.25);
  position:relative; z-index:1;
}
.form-hero-title { font-size:22px; font-weight:800; color:#fff; margin:0 0 4px; position:relative; z-index:1; }
.form-hero-sub   { font-size:13px; color:rgba(255,255,255,0.72); margin:0; position:relative; z-index:1; }

/* ── Amount card ───────────────────────────────────────── */
.denda-amount-card {
  display:flex; align-items:center; gap:14px;
  background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.22);
  border-radius:var(--radius-md); padding:14px 18px; margin-top:18px;
  position:relative; z-index:1;
}
.denda-amount-card i { font-size:22px; color:rgba(255,255,255,0.75); flex-shrink:0; }
.denda-amount-label { font-size:10px; font-weight:700; color:rgba(255,255,255,0.6); text-transform:uppercase; letter-spacing:0.6px; }
.denda-amount-value { font-size:24px; font-weight:900; color:#fff; font-family:'Courier New',monospace; letter-spacing:1px; margin-top:2px; }

/* ── Form body ─────────────────────────────────────────── */
.form-premium {
  background:#fff;
  border-radius:0 0 var(--radius-xl) var(--radius-xl);
  padding:32px;
  box-shadow: 0 20px 60px rgba(0,0,0,0.12);
}

/* ── Field ─────────────────────────────────────────────── */
.field-wrap { margin-bottom:22px; }
.field-label {
  display:flex; align-items:center; gap:8px;
  font-size:11.5px; font-weight:700; color:#374151;
  margin-bottom:8px; text-transform:uppercase; letter-spacing:0.7px;
}
.field-label-icon {
  width:24px; height:24px; background:#fee2e2; border-radius:6px;
  display:flex; align-items:center; justify-content:center;
  color:#dc2626; font-size:12px; flex-shrink:0;
}
.required-dot { width:6px; height:6px; background:#dc2626; border-radius:50%; margin-left:auto; }
.field-input {
  width:100%; padding:12px 16px;
  border:2px solid #e5e7eb; border-radius:var(--radius-md);
  font-size:14px; font-family:inherit; color:#111827;
  background:#fafafa; transition:all 0.2s; outline:none; box-sizing:border-box;
}
.field-input:focus { border-color:#dc2626; background:#fff; box-shadow:0 0 0 4px rgba(220,38,38,0.08); }
.field-input::placeholder { color:#9ca3af; }

/* ── Metode cards ──────────────────────────────────────── */
.metode-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; }
.metode-card input { display:none; }
.metode-card-label {
  display:flex; flex-direction:column; align-items:center; gap:8px;
  padding:16px 10px; border:2px solid #e5e7eb; border-radius:var(--radius-md);
  cursor:pointer; transition:all 0.2s; background:#fafafa; text-align:center;
}
.metode-card-label:hover { border-color:#fca5a5; background:#fef2f2; }
.metode-card input:checked + .metode-card-label {
  border-color:#dc2626; background:#fef2f2;
  box-shadow:0 0 0 3px rgba(220,38,38,0.10);
}
.metode-card-icon {
  width:40px; height:40px; border-radius:var(--radius-md);
  display:flex; align-items:center; justify-content:center; font-size:20px;
}
.metode-card-icon.cash     { background:#dcfce7; color:#16a34a; }
.metode-card-icon.transfer { background:#dbeafe; color:#2563eb; }
.metode-card-icon.lainnya  { background:#fef9c3; color:#ca8a04; }
.metode-card-name { font-size:12px; font-weight:700; color:#374151; }

/* ── Upload zone ───────────────────────────────────────── */
.upload-zone {
  border:2px dashed #e5e7eb; border-radius:var(--radius-md);
  padding:28px 20px; text-align:center; cursor:pointer;
  transition:all 0.2s; background:#fafafa; position:relative; display:none;
}
.upload-zone.show { display:block; animation:fadeIn 0.25s ease; }
.upload-zone:hover { border-color:#dc2626; background:#fef2f2; }
.upload-zone-icon { font-size:36px; color:#9ca3af; margin-bottom:10px; }
.upload-zone-text { font-size:13px; font-weight:600; color:#6b7280; }
.upload-zone-sub  { font-size:11.5px; color:#9ca3af; margin-top:4px; }
.upload-zone input[type=file] {
  position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%;
}
.upload-preview { display:none; background:#f0fdf4; border:1px solid #86efac; border-radius:var(--radius-md); padding:12px 16px; }
.upload-preview.show { display:flex; align-items:center; gap:10px; animation:fadeIn 0.2s ease; }

/* ── Change indicator ──────────────────────────────────── */
.change-info {
  display:none; padding:12px 16px;
  background:linear-gradient(135deg,#f0fdf4,#dcfce7);
  border:1px solid #86efac; border-radius:var(--radius-md);
  margin-top:8px;
}
.change-info.show { display:flex; align-items:center; gap:10px; animation:fadeIn 0.2s ease; }
.change-info-value { font-size:16px; font-weight:800; color:#15803d; font-family:'Courier New',monospace; }

/* ── Actions ───────────────────────────────────────────── */
.form-actions {
  display:flex; gap:12px; margin-top:28px;
  padding-top:24px; border-top:2px solid #f3f4f6;
}
.btn-submit {
  flex:1; padding:13px 24px;
  background:linear-gradient(135deg,#dc2626 0%,#b91c1c 100%);
  color:#fff; border:none; border-radius:var(--radius-md);
  font-size:14px; font-weight:700; cursor:pointer;
  display:flex; align-items:center; justify-content:center; gap:8px;
  transition:all 0.2s;
}
.btn-submit:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(220,38,38,0.35); }
.btn-submit i { font-size:16px; }
.btn-cancel {
  padding:13px 20px; background:#f3f4f6; color:#6b7280;
  border:none; border-radius:var(--radius-md); font-size:14px;
  font-weight:600; cursor:pointer; text-decoration:none;
  display:flex; align-items:center; gap:7px; white-space:nowrap; transition:all 0.2s;
}
.btn-cancel:hover { background:#e5e7eb; color:#374151; }
.btn-cancel i { font-size:15px; }

/* ── Alert ─────────────────────────────────────────────── */
.alert-premium {
  display:flex; align-items:flex-start; gap:12px;
  padding:14px 18px; background:#fef2f2; border:1px solid #fecaca; border-left:4px solid #dc2626;
  border-radius:var(--radius-md); margin-bottom:20px; font-size:13.5px; color:#991b1b;
}
.alert-premium i { font-size:16px; flex-shrink:0; margin-top:1px; }

/* ── Prefix Rp ─────────────────────────────────────────── */
.price-input-wrap { position:relative; }
.price-prefix {
  position:absolute; left:14px; top:50%; transform:translateY(-50%);
  font-size:13px; font-weight:700; color:#6b7280; pointer-events:none;
}
.price-input { padding-left:46px !important; }

@keyframes fadeIn { from{opacity:0;transform:translateY(-4px)} to{opacity:1;transform:translateY(0)} }
</style>
HTML;
include "../../config/layout_petugas_top.php";
?>

<div class="form-container">

<?php if ($error): ?>
  <div class="alert-premium">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <span><?= htmlspecialchars($error) ?></span>
  </div>
<?php endif; ?>

<div style="border-radius:var(--radius-xl);overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.12);">

  <!-- HERO HEADER -->
  <div class="form-hero">
    <div class="form-hero-badge">
      <i class="bi bi-exclamation-triangle-fill"></i>
      PEMBAYARAN DENDA
    </div>
    <div class="form-hero-icon">
      <i class="bi bi-cash-coin"></i>
    </div>
    <h2 class="form-hero-title">Konfirmasi Pembayaran</h2>
    <p class="form-hero-sub">Denda #<?= $id_denda ?> &mdash; Konfirmasi pelunasan denda warga</p>
    <div class="denda-amount-card">
      <i class="bi bi-wallet2"></i>
      <div>
        <div class="denda-amount-label">Total Denda Harus Dibayar</div>
        <div class="denda-amount-value">Rp <?= number_format($jumlahDenda, 0, ',', '.') ?></div>
      </div>
    </div>
  </div>

  <!-- FORM BODY -->
  <div class="form-premium">
    <form method="POST" enctype="multipart/form-data">
      <?= csrfField() ?>

      <!-- Jumlah Bayar -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-cash"></i></span>
          Jumlah Bayar
          <span class="required-dot"></span>
        </div>
        <div class="price-input-wrap">
          <span class="price-prefix">Rp</span>
          <input type="number" name="jumlah_bayar" id="jumlahBayar"
                 class="field-input price-input"
                 placeholder="<?= number_format($jumlahDenda,0,'','') ?>"
                 min="<?= $jumlahDenda ?>" step="1000" required autofocus>
        </div>
        <div class="change-info" id="changeInfo">
          <i class="bi bi-arrow-return-right" style="color:#16a34a;flex-shrink:0;font-size:16px;"></i>
          <div>
            <div style="font-size:11px;color:#16a34a;font-weight:600;">Uang kembalian</div>
            <div class="change-info-value" id="changeValue">Rp 0</div>
          </div>
        </div>
      </div>

      <!-- Metode Pembayaran -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-credit-card-fill"></i></span>
          Metode Pembayaran
          <span class="required-dot"></span>
        </div>
        <div class="metode-grid">
          <label class="metode-card">
            <input type="radio" name="metode" value="CASH" id="metodeCash" checked onchange="toggleBukti()">
            <span class="metode-card-label">
              <span class="metode-card-icon cash"><i class="bi bi-cash-stack"></i></span>
              <span class="metode-card-name">CASH</span>
            </span>
          </label>
          <label class="metode-card">
            <input type="radio" name="metode" value="TRANSFER" onchange="toggleBukti()">
            <span class="metode-card-label">
              <span class="metode-card-icon transfer"><i class="bi bi-bank2"></i></span>
              <span class="metode-card-name">TRANSFER</span>
            </span>
          </label>
          <label class="metode-card">
            <input type="radio" name="metode" value="LAINNYA" onchange="toggleBukti()">
            <span class="metode-card-label">
              <span class="metode-card-icon lainnya"><i class="bi bi-three-dots"></i></span>
              <span class="metode-card-name">LAINNYA</span>
            </span>
          </label>
        </div>
      </div>

      <!-- Upload Bukti -->
      <div class="field-wrap" id="buktiWrap" style="display:none;">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-image-fill"></i></span>
          Bukti Pembayaran
          <span class="required-dot"></span>
        </div>
        <div class="upload-zone show" id="uploadZone">
          <input type="file" name="bukti" id="buktiInput" accept="image/*" onchange="previewFile(this)">
          <div class="upload-zone-icon"><i class="bi bi-cloud-arrow-up"></i></div>
          <div class="upload-zone-text">Klik atau drop foto bukti pembayaran</div>
          <div class="upload-zone-sub">JPG, PNG, GIF &mdash; Maks 5MB</div>
        </div>
        <div class="upload-preview" id="uploadPreview">
          <i class="bi bi-image-fill" style="color:#16a34a;font-size:24px;flex-shrink:0;"></i>
          <div style="flex:1;">
            <div style="font-size:13px;font-weight:600;color:#166534;" id="previewName"></div>
            <div style="font-size:11px;color:#4ade80;cursor:pointer;" onclick="resetFile()">Ganti file</div>
          </div>
          <i class="bi bi-check-circle-fill" style="color:#16a34a;font-size:20px;"></i>
        </div>
      </div>

      <div class="form-actions">
        <a href="detail.php?id=<?= $id_denda ?>" class="btn-cancel">
          <i class="bi bi-arrow-left"></i> Batal
        </a>
        <button type="submit" class="btn-submit">
          <i class="bi bi-check-circle-fill"></i> Konfirmasi Lunas
        </button>
      </div>
    </form>
  </div>
</div>
</div>

<script>
const totalDenda  = <?= $jumlahDenda ?>;
const jumlahBayar = document.getElementById('jumlahBayar');
const changeInfo  = document.getElementById('changeInfo');
const changeValue = document.getElementById('changeValue');

jumlahBayar.addEventListener('input', () => {
  const bayar     = parseFloat(jumlahBayar.value) || 0;
  const kembalian = bayar - totalDenda;
  if (bayar >= totalDenda && kembalian > 0) {
    changeValue.textContent = 'Rp ' + kembalian.toLocaleString('id-ID');
    changeInfo.classList.add('show');
  } else {
    changeInfo.classList.remove('show');
  }
});

function toggleBukti() {
  const metode = document.querySelector('input[name=metode]:checked').value;
  document.getElementById('buktiWrap').style.display = metode === 'CASH' ? 'none' : 'block';
}
toggleBukti();

function previewFile(input) {
  if (input.files && input.files[0]) {
    document.getElementById('previewName').textContent = input.files[0].name;
    document.getElementById('uploadZone').style.display = 'none';
    document.getElementById('uploadPreview').classList.add('show');
  }
}
function resetFile() {
  document.getElementById('buktiInput').value = '';
  document.getElementById('uploadPreview').classList.remove('show');
  document.getElementById('uploadZone').style.display = 'block';
}
</script>

<?php include "../../config/layout_bottom.php"; ?>
