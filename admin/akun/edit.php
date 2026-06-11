<?php
require_once "../../config/auth_check.php";
requireRole("ADMIN");

$id = $_GET['id'] ?? null;
if (!$id) { header("Location: list.php"); exit; }

$stmt = $pdo->prepare("SELECT u.*, w.nama, w.nik, w.alamat, w.no_hp FROM users u LEFT JOIN warga w ON u.id_warga = w.id_warga WHERE u.id_user = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) { $_SESSION['flash'] = "Data tidak ditemukan!"; header("Location: list.php"); exit; }

// Daftar semua warga untuk dropdown (yang belum punya akun, atau warga milik akun ini)
$daftarWarga = $pdo->prepare("
    SELECT w.* FROM warga w
    WHERE w.id_warga NOT IN (SELECT id_warga FROM users WHERE id_warga IS NOT NULL AND id_user != ?)
    ORDER BY w.nama ASC
");
$daftarWarga->execute([$id]);
$wargaList = $daftarWarga->fetchAll(PDO::FETCH_ASSOC);

$error = "";

if (isset($_POST['update'])) {
    $username      = trim($_POST['username']);
    $role          = $_POST['role'];
    $status        = $_POST['status'];
    $password      = trim($_POST['password']);
    $blokir_sampai = ($_POST['blokir_sampai'] != "") ? $_POST['blokir_sampai'] : null;
    // Warga: bisa pilih id_warga baru, atau kosongkan (null)
    $id_warga_baru = !empty($_POST['id_warga']) ? (int)$_POST['id_warga'] : null;

    if ($username == "" || $role == "" || $status == "") {
        $error = "Field wajib tidak boleh kosong!";
    } else {
        $cek = $pdo->prepare("SELECT * FROM users WHERE username = ? AND id_user != ?");
        $cek->execute([$username, $id]);
        if ($cek->rowCount() > 0) {
            $error = "Username sudah digunakan akun lain!";
        } else {
            // Cek id_warga tidak dipakai user lain
            if ($id_warga_baru) {
                $cekW = $pdo->prepare("SELECT id_user FROM users WHERE id_warga = ? AND id_user != ?");
                $cekW->execute([$id_warga_baru, $id]);
                if ($cekW->rowCount() > 0) {
                    $error = "Warga tersebut sudah terhubung ke akun lain!";
                }
            }
            if (!$error) {
                // Update data warga jika ada perubahan
                if ($id_warga_baru && isset($_POST['ubah_warga_data'])) {
                    $namaW  = trim($_POST['nama_warga']);
                    $nikW   = trim($_POST['nik_warga']);
                    $alamatW= trim($_POST['alamat_warga']);
                    $hpW    = trim($_POST['hp_warga']);
                    if ($namaW && $nikW) {
                        $pdo->prepare("UPDATE warga SET nama=?, nik=?, alamat=?, no_hp=? WHERE id_warga=?")
                            ->execute([$namaW, $nikW, $alamatW, $hpW, $id_warga_baru]);
                    }
                }

                // Update users
                if ($password != "") {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET username=?, password=?, role=?, status=?, blokir_sampai=?, id_warga=? WHERE id_user=?")
                        ->execute([$username, $hash, $role, $status, $blokir_sampai, $id_warga_baru, $id]);
                } else {
                    $pdo->prepare("UPDATE users SET username=?, role=?, status=?, blokir_sampai=?, id_warga=? WHERE id_user=?")
                        ->execute([$username, $role, $status, $blokir_sampai, $id_warga_baru, $id]);
                }

                $_SESSION['flash'] = "Akun berhasil diperbarui.";
                header("Location: list.php");
                exit;
            }
        }
    }
}

$pageTitle    = "Edit Akun";
$pageSubtitle = "Perbarui data akun #" . (int)$id;
$extraHead    = <<<HTML
<style>
.form-hero {
  background: linear-gradient(135deg, #0f766e 0%, #0d5c56 55%, #064e47 100%);
  border-radius: var(--radius-xl) var(--radius-xl) 0 0;
  padding: 32px 32px 40px; position: relative; overflow: hidden;
}
.form-hero::before { content:''; position:absolute; top:-40px; right:-40px; width:200px; height:200px; border-radius:50%; background:rgba(255,255,255,0.07); }
.form-hero::after  { content:''; position:absolute; bottom:-30px; left:30px; width:120px; height:120px; border-radius:50%; background:rgba(255,255,255,0.04); }
.form-hero-badge { display:inline-flex; align-items:center; gap:6px; background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); border-radius:var(--radius-full); padding:4px 12px; font-size:11px; font-weight:600; color:rgba(255,255,255,0.85); margin-bottom:14px; letter-spacing:0.5px; position:relative; z-index:1; }
.form-hero-icon { width:64px; height:64px; background:rgba(255,255,255,0.15); border-radius:var(--radius-lg); display:flex; align-items:center; justify-content:center; font-size:28px; margin-bottom:16px; backdrop-filter:blur(8px); border:1px solid rgba(255,255,255,0.2); position:relative; z-index:1; }
.form-hero-title { font-size:22px; font-weight:700; color:#fff; margin:0 0 4px; position:relative; z-index:1; }
.form-hero-sub   { font-size:13px; color:rgba(255,255,255,0.7); margin:0; position:relative; z-index:1; }
.user-chip { display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.25); border-radius:var(--radius-full); padding:8px 14px; margin-top:14px; position:relative; z-index:1; }
.user-chip-avatar { width:28px; height:28px; background:rgba(255,255,255,0.25); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:800; color:#fff; }
.user-chip-name   { font-size:13px; font-weight:700; color:#fff; }
.user-chip-role   { font-size:11px; color:rgba(255,255,255,0.6); }
.form-premium { background:#fff; border-radius:0 0 var(--radius-xl) var(--radius-xl); padding:32px; box-shadow:var(--shadow-xl); }
.field-wrap { margin-bottom:22px; }
.field-label { display:flex; align-items:center; gap:8px; font-size:12px; font-weight:600; color:#374151; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.6px; }
.field-label-icon { width:22px; height:22px; background:#ccfbf1; border-radius:6px; display:flex; align-items:center; justify-content:center; color:#0f766e; font-size:11px; }
.required-dot { width:6px; height:6px; background:var(--danger); border-radius:50%; margin-left:auto; }
.field-input { width:100%; padding:12px 16px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:14px; font-family:inherit; color:#111827; background:#fafafa; transition:all 0.2s; outline:none; box-sizing:border-box; }
.field-input:focus { border-color:#0f766e; background:#fff; box-shadow:0 0 0 4px rgba(15,118,110,0.08); }
.field-input::placeholder { color:#9ca3af; }
.field-hint { font-size:11.5px; color:#9ca3af; margin-top:6px; display:flex; align-items:center; gap:4px; }
.role-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; }
.role-card input[type=radio] { display:none; }
.role-card-label { display:flex; flex-direction:column; align-items:center; gap:8px; padding:16px 12px; border:2px solid #e5e7eb; border-radius:var(--radius-md); cursor:pointer; transition:all 0.2s; background:#fafafa; text-align:center; }
.role-card-label:hover { border-color:#0f766e; }
.role-card input:checked + .role-card-label { border-color:#0f766e; background:#f0fdfa; box-shadow:0 0 0 3px rgba(15,118,110,0.12); }
.role-card-icon { width:40px; height:40px; border-radius:var(--radius-md); display:flex; align-items:center; justify-content:center; font-size:18px; }
.role-card-icon.user    { background:#dbeafe; color:#2563eb; }
.role-card-icon.petugas { background:#fef3c7; color:#d97706; }
.role-card-icon.admin   { background:#fce7f3; color:#db2777; }
.role-card-name { font-size:12px; font-weight:700; color:#374151; }
.status-row { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.status-card input[type=radio] { display:none; }
.status-card-label { display:flex; align-items:center; gap:10px; padding:14px 16px; border:2px solid #e5e7eb; border-radius:var(--radius-md); cursor:pointer; transition:all 0.2s; background:#fafafa; }
.status-card input:checked + .status-card-label.aktif  { border-color:#16a34a; background:#f0fdf4; }
.status-card input:checked + .status-card-label.blokir { border-color:#dc2626; background:#fef2f2; }
.status-dot { width:10px; height:10px; border-radius:50%; flex-shrink:0; }
.status-dot.aktif  { background:#16a34a; box-shadow:0 0 0 3px #bbf7d0; }
.status-dot.blokir { background:#dc2626; box-shadow:0 0 0 3px #fecaca; }
.pw-wrapper { position:relative; }
.pw-toggle { position:absolute; right:14px; top:50%; transform:translateY(-50%); background:none; border:none; color:#9ca3af; cursor:pointer; font-size:15px; padding:0; transition:color 0.15s; }
.pw-toggle:hover { color:#0f766e; }

/* Warga section */
.warga-section { border:2px solid #e5e7eb; border-radius:var(--radius-md); overflow:hidden; }
.warga-section-head { background:#f8fafc; padding:12px 16px; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #e5e7eb; }
.warga-section-title { font-size:13px; font-weight:700; color:#374151; display:flex; align-items:center; gap:8px; }
.warga-section-body { padding:16px; }
.warga-select { width:100%; padding:11px 14px; border:2px solid #e5e7eb; border-radius:var(--radius-md); font-size:13px; font-family:inherit; background:#fafafa; color:#374151; outline:none; transition:border-color 0.2s; }
.warga-select:focus { border-color:#0f766e; }
.warga-detail-box { margin-top:14px; background:#f0fdfa; border:1px solid #99f6e4; border-radius:var(--radius-md); padding:14px 16px; }
.warga-detail-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.warga-detail-field label { font-size:11px; font-weight:600; color:#0f766e; display:block; margin-bottom:5px; }
.warga-detail-field input { width:100%; padding:8px 12px; border:1.5px solid #6ee7d3; border-radius:var(--radius-md); font-size:13px; font-family:inherit; color:#111827; background:#fff; outline:none; box-sizing:border-box; transition:border-color 0.2s; }
.warga-detail-field input:focus { border-color:#0f766e; }
.btn-edit-warga { padding:5px 12px; background:#0f766e; color:#fff; border:none; border-radius:var(--radius-md); font-size:11px; font-weight:600; cursor:pointer; display:flex; align-items:center; gap:5px; transition:all 0.2s; }
.btn-edit-warga:hover { background:#0d5c56; }

.form-divider { display:flex; align-items:center; gap:12px; margin:24px 0; }
.form-divider-line { flex:1; height:1px; background:#e5e7eb; }
.form-divider-text { font-size:11px; font-weight:600; color:#9ca3af; text-transform:uppercase; letter-spacing:0.5px; }
.form-actions { display:flex; gap:12px; margin-top:28px; padding-top:24px; border-top:2px solid #f3f4f6; }
.btn-submit { flex:1; padding:13px 24px; background:linear-gradient(135deg,#0f766e,#0d5c56); color:#fff; border:none; border-radius:var(--radius-md); font-size:14px; font-weight:700; cursor:pointer; transition:all 0.2s; display:flex; align-items:center; justify-content:center; gap:8px; }
.btn-submit:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(15,118,110,0.35); }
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
  <div class="form-hero">
    <div class="form-hero-badge"><i class="bi bi-pencil-fill"></i> EDIT AKUN</div>
    <div class="form-hero-icon"><i class="bi bi-person-gear"></i></div>
    <h2 class="form-hero-title">Edit Akun</h2>
    <p class="form-hero-sub">Perbarui data akun, role, status, dan data warga terhubung</p>
    <div class="user-chip">
      <div class="user-chip-avatar"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
      <div>
        <div class="user-chip-name"><?= htmlspecialchars($user['username']) ?></div>
        <div class="user-chip-role"><?= htmlspecialchars($user['role']) ?></div>
      </div>
    </div>
  </div>

  <div class="form-premium">
    <form method="POST" id="formEdit">

      <!-- Username -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-at"></i></span>
          Username <span class="required-dot"></span>
        </div>
        <input type="text" name="username" class="field-input"
               value="<?= htmlspecialchars($user['username']) ?>" required autocomplete="off">
        <div class="field-hint"><i class="bi bi-info-circle"></i> Username harus unik</div>
      </div>

      <!-- Password -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-key-fill"></i></span>
          Password Baru
        </div>
        <div class="pw-wrapper">
          <input type="password" name="password" id="pwField" class="field-input"
                 placeholder="Kosongkan jika tidak ingin mengubah" style="padding-right:44px;">
          <button type="button" class="pw-toggle" onclick="togglePw()">
            <i class="bi bi-eye-slash" id="pwIcon"></i>
          </button>
        </div>
      </div>

      <!-- Role -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-person-badge-fill"></i></span>
          Role Akun <span class="required-dot"></span>
        </div>
        <div class="role-grid">
          <label class="role-card">
            <input type="radio" name="role" value="USER" <?= $user['role']=='USER'?'checked':'' ?>>
            <span class="role-card-label"><span class="role-card-icon user"><i class="bi bi-person-fill"></i></span><span class="role-card-name">USER</span></span>
          </label>
          <label class="role-card">
            <input type="radio" name="role" value="PETUGAS" <?= $user['role']=='PETUGAS'?'checked':'' ?>>
            <span class="role-card-label"><span class="role-card-icon petugas"><i class="bi bi-person-workspace"></i></span><span class="role-card-name">PETUGAS</span></span>
          </label>
          <label class="role-card">
            <input type="radio" name="role" value="ADMIN" <?= $user['role']=='ADMIN'?'checked':'' ?>>
            <span class="role-card-label"><span class="role-card-icon admin"><i class="bi bi-shield-fill"></i></span><span class="role-card-name">ADMIN</span></span>
          </label>
        </div>
      </div>

      <!-- Status -->
      <div class="field-wrap">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-toggle-on"></i></span>
          Status Akun <span class="required-dot"></span>
        </div>
        <div class="status-row">
          <label class="status-card">
            <input type="radio" name="status" value="AKTIF" id="stAktif"
                   <?= $user['status']=='AKTIF'?'checked':'' ?> onchange="toggleBlokir()">
            <span class="status-card-label aktif">
              <span class="status-dot aktif"></span>
              <div><div style="font-size:13px;font-weight:700;color:#166534;">AKTIF</div><div style="font-size:11px;color:#16a34a;">Akun dapat digunakan</div></div>
            </span>
          </label>
          <label class="status-card">
            <input type="radio" name="status" value="BLOKIR" id="stBlokir"
                   <?= $user['status']=='BLOKIR'?'checked':'' ?> onchange="toggleBlokir()">
            <span class="status-card-label blokir">
              <span class="status-dot blokir"></span>
              <div><div style="font-size:13px;font-weight:700;color:#991b1b;">BLOKIR</div><div style="font-size:11px;color:#dc2626;">Akses ditangguhkan</div></div>
            </span>
          </label>
        </div>
      </div>

      <!-- Tanggal blokir -->
      <div class="field-wrap" id="blokirSection" style="<?= $user['status']!='BLOKIR'?'display:none;':'' ?>">
        <div class="field-label">
          <span class="field-label-icon"><i class="bi bi-calendar-x-fill"></i></span>
          Blokir Sampai Tanggal
        </div>
        <input type="date" name="blokir_sampai" class="field-input"
               value="<?= htmlspecialchars($user['blokir_sampai'] ?? '') ?>">
        <div class="field-hint"><i class="bi bi-info-circle"></i> Kosongkan untuk blokir permanen</div>
      </div>

      <div class="form-divider">
        <div class="form-divider-line"></div>
        <span class="form-divider-text"><i class="bi bi-people-fill"></i> Data Warga Terhubung</span>
        <div class="form-divider-line"></div>
      </div>

      <!-- Warga section — bisa diubah -->
      <div class="field-wrap">
        <div class="warga-section">
          <div class="warga-section-head">
            <span class="warga-section-title"><i class="bi bi-person-vcard" style="color:#0f766e;"></i> Pilih Warga</span>
            <?php if ($user['id_warga']): ?>
            <label style="display:flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:#0f766e;cursor:pointer;">
              <input type="checkbox" name="ubah_warga_data" id="cbEditWarga" onchange="toggleEditWarga(this.checked)" style="width:14px;height:14px;">
              Edit data warga juga
            </label>
            <?php endif; ?>
          </div>
          <div class="warga-section-body">
            <select name="id_warga" class="warga-select" id="wargaSelect" onchange="onWargaChange(this)">
              <option value="">— Tidak terhubung (akun tanpa warga) —</option>
              <?php if ($user['id_warga'] && !in_array($user['id_warga'], array_column($wargaList, 'id_warga'))): ?>
                <!-- Warga saat ini (sudah terhubung) -->
                <option value="<?= $user['id_warga'] ?>" selected>
                  <?= htmlspecialchars($user['nama']) ?> — NIK: <?= htmlspecialchars($user['nik']) ?> (saat ini)
                </option>
              <?php endif; ?>
              <?php foreach ($wargaList as $w): ?>
                <option value="<?= $w['id_warga'] ?>"
                  <?= $user['id_warga'] == $w['id_warga'] ? 'selected' : '' ?>
                  data-nama="<?= htmlspecialchars($w['nama']) ?>"
                  data-nik="<?= htmlspecialchars($w['nik']) ?>"
                  data-alamat="<?= htmlspecialchars($w['alamat'] ?? '') ?>"
                  data-hp="<?= htmlspecialchars($w['no_hp'] ?? '') ?>">
                  <?= htmlspecialchars($w['nama']) ?> — NIK: <?= htmlspecialchars($w['nik']) ?>
                </option>
              <?php endforeach; ?>
            </select>

            <!-- Form edit data warga (muncul jika checkbox dicentang) -->
            <div class="warga-detail-box" id="wargaEditBox" style="display:none;">
              <div style="font-size:12px;font-weight:700;color:#0f766e;margin-bottom:10px;"><i class="bi bi-pencil-square"></i> Edit Data Warga</div>
              <div class="warga-detail-grid">
                <div class="warga-detail-field">
                  <label>Nama Lengkap *</label>
                  <input type="text" name="nama_warga" id="wNama" value="<?= htmlspecialchars($user['nama'] ?? '') ?>">
                </div>
                <div class="warga-detail-field">
                  <label>NIK (16 digit) *</label>
                  <input type="text" name="nik_warga" id="wNik" maxlength="16" value="<?= htmlspecialchars($user['nik'] ?? '') ?>">
                </div>
                <div class="warga-detail-field" style="grid-column:1/-1;">
                  <label>Alamat</label>
                  <input type="text" name="alamat_warga" id="wAlamat" value="<?= htmlspecialchars($user['alamat'] ?? '') ?>">
                </div>
                <div class="warga-detail-field">
                  <label>No HP</label>
                  <input type="text" name="hp_warga" id="wHp" value="<?= htmlspecialchars($user['no_hp'] ?? '') ?>">
                </div>
              </div>
            </div>

            <div class="field-hint" style="margin-top:10px;"><i class="bi bi-info-circle"></i> Hanya warga yang belum memiliki akun yang tersedia di daftar</div>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <a href="list.php" class="btn-cancel"><i class="bi bi-arrow-left"></i> Batal</a>
        <button type="submit" name="update" class="btn-submit">
          <i class="bi bi-save-fill"></i> Simpan Perubahan
        </button>
      </div>
    </form>
  </div>
</div>
</div>

<script>
function toggleBlokir() {
  const blokir  = document.getElementById('stBlokir').checked;
  document.getElementById('blokirSection').style.display = blokir ? 'block' : 'none';
}
function togglePw() {
  const f = document.getElementById('pwField');
  const i = document.getElementById('pwIcon');
  f.type = f.type === 'password' ? 'text' : 'password';
  i.className = f.type === 'text' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
function toggleEditWarga(checked) {
  document.getElementById('wargaEditBox').style.display = checked ? 'block' : 'none';
}
function onWargaChange(sel) {
  const opt = sel.options[sel.selectedIndex];
  // Isi form edit warga dengan data dari option
  const nama   = opt.dataset.nama   || '';
  const nik    = opt.dataset.nik    || '';
  const alamat = opt.dataset.alamat || '';
  const hp     = opt.dataset.hp     || '';
  document.getElementById('wNama').value   = nama;
  document.getElementById('wNik').value    = nik;
  document.getElementById('wAlamat').value = alamat;
  document.getElementById('wHp').value     = hp;
  // Kalau tidak ada warga dipilih, sembunyikan box edit
  const cbEdit = document.getElementById('cbEditWarga');
  if (!sel.value) {
    if (cbEdit) { cbEdit.checked = false; }
    document.getElementById('wargaEditBox').style.display = 'none';
  }
}
</script>

<?php include "../../config/layout_bottom.php"; ?>
