<?php
// user/profil.php
// Halaman profil warga – menampilkan data diri dan form ganti password
require_once "../config/auth_check.php";
requireRole("USER");
require_once "../config/cek_akun_aktif.php";

$id_user  = $_SESSION["id_user"];
$id_warga = $_SESSION["id_warga"];
$statusAkun = cekStatusAkun($pdo, $id_user);

// Ambil data lengkap user + warga
$stmt = $pdo->prepare("
  SELECT u.id_user, u.username, u.role, u.status, u.blokir_sampai, u.created_at AS join_date,
         w.id_warga, w.nik, w.nama, w.alamat, w.no_hp
  FROM users u
  LEFT JOIN warga w ON u.id_warga = w.id_warga
  WHERE u.id_user = ?
");
$stmt->execute([$id_user]);
$profil = $stmt->fetch(PDO::FETCH_ASSOC);

$success = "";
$errors  = [];

// HANDLE FORM SUBMIT
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    requireCsrfToken();
    $tab = $_POST["tab"] ?? "profil";

    if ($tab == "profil") {
        $nama   = trim($_POST["nama"]   ?? "");
        $alamat = trim($_POST["alamat"] ?? "");
        $no_hp  = trim($_POST["no_hp"]  ?? "");
        $nik    = trim($_POST["nik"]    ?? "");

        if (!$nama)  $errors[] = "Nama tidak boleh kosong.";
        if (!$nik)   $errors[] = "NIK tidak boleh kosong.";

        if (empty($errors)) {
            // Cek NIK duplikat (selain warga ini sendiri)
            $cekNik = $pdo->prepare("SELECT id_warga FROM warga WHERE nik=? AND id_warga!=?");
            $cekNik->execute([$nik, $id_warga]);
            if ($cekNik->fetch()) {
                $errors[] = "NIK sudah digunakan oleh warga lain.";
            } else {
                $pdo->prepare("UPDATE warga SET nik=?, nama=?, alamat=?, no_hp=? WHERE id_warga=?")
                    ->execute([$nik, $nama, $alamat, $no_hp, $id_warga]);
                $success = "Data profil berhasil diperbarui!";
                // Refresh
                $stmt->execute([$id_user]);
                $profil = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        }
    }

    if ($tab == "password") {
        $pwd_lama  = $_POST["pwd_lama"]  ?? "";
        $pwd_baru  = $_POST["pwd_baru"]  ?? "";
        $pwd_ulang = $_POST["pwd_ulang"] ?? "";

        // Ambil password hash
        $stmtPwd = $pdo->prepare("SELECT password FROM users WHERE id_user=?");
        $stmtPwd->execute([$id_user]);
        $hash = $stmtPwd->fetchColumn();

        if (!password_verify($pwd_lama, $hash))  $errors[] = "Password lama salah.";
        elseif (strlen($pwd_baru) < 6)            $errors[] = "Password baru minimal 6 karakter.";
        elseif ($pwd_baru !== $pwd_ulang)          $errors[] = "Konfirmasi password tidak cocok.";

        if (empty($errors)) {
            $newHash = password_hash($pwd_baru, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE users SET password=? WHERE id_user=?")->execute([$newHash, $id_user]);
            $success = "Password berhasil diubah!";
        }
    }
}

// Stats
$stmtBooking = $pdo->prepare("SELECT COUNT(*) FROM booking WHERE id_user=?"); $stmtBooking->execute([$id_user]);
$cntBooking  = $stmtBooking->fetchColumn();
$stmtPinjam  = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_user=?"); $stmtPinjam->execute([$id_user]);
$cntPinjam   = $stmtPinjam->fetchColumn();
$stmtDenda   = $pdo->prepare("SELECT COUNT(*) FROM denda d JOIN detail_peminjaman dp ON d.id_detail=dp.id_detail JOIN peminjaman p ON dp.id_peminjaman=p.id_peminjaman WHERE p.id_user=? AND d.status='BELUM_LUNAS'");
$stmtDenda->execute([$id_user]); $cntDenda = $stmtDenda->fetchColumn();

$activeTab = $_POST["tab"] ?? "profil";

$pageTitle    = "Profil Saya";
$pageSubtitle = "Informasi akun dan data warga";
include "../config/layout_user_top.php";
?>

<?php if($success): ?>
  <div class="alert alert-success" data-auto-close>
    <span class="alert-icon"><i class="bi bi-check-circle-fill"></i></span>
    <span><?= htmlspecialchars($success) ?></span>
  </div>
<?php endif; ?>
<?php if(!empty($errors)): ?>
  <div class="alert alert-danger">
    <span class="alert-icon"><i class="bi bi-exclamation-circle-fill"></i></span>
    <div><?php foreach($errors as $e): ?><div>• <?= htmlspecialchars($e) ?></div><?php endforeach; ?></div>
  </div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:300px 1fr;gap:24px;align-items:start;" class="profil-grid">

  <!-- LEFT: Profile card -->
  <div>
    <!-- Avatar & info card -->
    <div class="card" style="margin-bottom:16px;">
      <div style="background:linear-gradient(135deg,var(--primary) 0%,var(--primary-light) 100%);height:80px;border-radius:var(--radius-lg) var(--radius-lg) 0 0;position:relative;">
        <div style="position:absolute;bottom:-36px;left:50%;transform:translateX(-50%);width:72px;height:72px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:800;color:white;border:4px solid white;box-shadow:var(--shadow-md);">
          <?= strtoupper(substr($profil['nama'] ?? $profil['username'], 0, 1)) ?>
        </div>
      </div>
      <div style="padding:48px 20px 20px;text-align:center;">
        <h3 style="font-size:17px;font-weight:800;color:var(--dark);margin:0 0 4px;"><?= htmlspecialchars($profil['nama'] ?? '-') ?></h3>
        <p style="font-size:13px;color:var(--gray-500);margin:0 0 12px;">@<?= htmlspecialchars($profil['username']) ?></p>
        <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
          <span class="badge badge-primary"><i class="bi bi-person-fill"></i> Warga</span>
          <span class="badge <?= $profil['status']=='AKTIF'?'badge-success':'badge-danger' ?>">
            <i class="bi bi-<?= $profil['status']=='AKTIF'?'check-circle':'ban' ?>"></i> <?= $profil['status'] ?>
          </span>
        </div>
        <?php if($profil['status']=='BLOKIR' && $profil['blokir_sampai']): ?>
          <p style="font-size:12px;color:var(--danger);margin-top:8px;"><i class="bi bi-calendar-x"></i> Blokir s/d <?= date('d M Y', strtotime($profil['blokir_sampai'])) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Stats mini -->
    <div class="card" style="margin-bottom:16px;">
      <div class="card-body-custom" style="padding:16px;">
        <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;color:var(--gray-500);margin:0 0 12px;">Statistik Akun</p>
        <div style="display:flex;flex-direction:column;gap:10px;">
          <div style="display:flex;align-items:center;justify-content:space-between;">
            <span style="font-size:13px;color:var(--gray-700);display:flex;align-items:center;gap:7px;"><i class="bi bi-calendar2-check" style="color:var(--primary);"></i> Total Booking</span>
            <span style="font-weight:700;font-size:15px;font-family:'Fira Code',monospace;"><?= $cntBooking ?></span>
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;">
            <span style="font-size:13px;color:var(--gray-700);display:flex;align-items:center;gap:7px;"><i class="bi bi-arrow-left-right" style="color:var(--info);"></i> Total Pinjam</span>
            <span style="font-weight:700;font-size:15px;font-family:'Fira Code',monospace;"><?= $cntPinjam ?></span>
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;">
            <span style="font-size:13px;color:var(--gray-700);display:flex;align-items:center;gap:7px;"><i class="bi bi-receipt" style="color:var(--danger);"></i> Denda Belum Lunas</span>
            <span style="font-weight:700;font-size:15px;font-family:'Fira Code',monospace;color:<?= $cntDenda>0?'var(--danger)':'var(--success)' ?>;"><?= $cntDenda ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Info NIK -->
    <div class="card">
      <div class="card-body-custom" style="padding:16px;">
        <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;color:var(--gray-500);margin:0 0 12px;">Info Identitas</p>
        <div style="display:flex;flex-direction:column;gap:8px;">
          <div>
            <div style="font-size:11px;color:var(--gray-500);font-weight:600;">NIK</div>
            <code style="background:var(--gray-100);padding:2px 8px;border-radius:4px;font-size:13px;"><?= htmlspecialchars($profil['nik'] ?? '-') ?></code>
          </div>
          <div>
            <div style="font-size:11px;color:var(--gray-500);font-weight:600;">No. HP</div>
            <div style="font-size:13.5px;font-weight:600;"><?= htmlspecialchars($profil['no_hp'] ?? '-') ?></div>
          </div>
          <div>
            <div style="font-size:11px;color:var(--gray-500);font-weight:600;">Bergabung</div>
            <div style="font-size:13px;"><?= $profil['join_date'] ? date('d M Y', strtotime($profil['join_date'])) : '-' ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- RIGHT: Edit forms -->
  <div>
    <!-- Tab navigation -->
    <div style="display:flex;gap:4px;margin-bottom:20px;background:var(--gray-100);padding:4px;border-radius:var(--radius-md);width:fit-content;">
      <button onclick="switchTab('profil')" id="tab-profil"
        style="padding:8px 20px;border:none;border-radius:9px;font-size:13.5px;font-weight:600;cursor:pointer;transition:all 0.2s;background:<?= $activeTab=='profil'?'white':'transparent' ?>;color:<?= $activeTab=='profil'?'var(--dark)':'var(--gray-500)' ?>;box-shadow:<?= $activeTab=='profil'?'var(--shadow-sm)':'none' ?>;">
        <i class="bi bi-person"></i> Data Diri
      </button>
      <button onclick="switchTab('password')" id="tab-password"
        style="padding:8px 20px;border:none;border-radius:9px;font-size:13.5px;font-weight:600;cursor:pointer;transition:all 0.2s;background:<?= $activeTab=='password'?'white':'transparent' ?>;color:<?= $activeTab=='password'?'var(--dark)':'var(--gray-500)' ?>;box-shadow:<?= $activeTab=='password'?'var(--shadow-sm)':'none' ?>;">
        <i class="bi bi-lock"></i> Ganti Password
      </button>
    </div>

    <!-- Tab: Data Diri -->
    <div id="panel-profil" style="display:<?= $activeTab=='profil'?'block':'none' ?>;">
      <div class="card">
        <div class="card-header-custom">
          <div>
            <h3 class="card-title-custom"><i class="bi bi-person-vcard" style="color:var(--primary);"></i> Edit Data Diri</h3>
            <p class="card-subtitle-custom">Perbarui informasi profil warga Anda</p>
          </div>
        </div>
        <div class="card-body-custom">
          <form method="POST" autocomplete="off">
            <?= csrfField() ?>
            <input type="hidden" name="tab" value="profil">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
              <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">Nama Lengkap <span class="required">*</span></label>
                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($profil['nama'] ?? '') ?>" required placeholder="Nama sesuai KTP">
              </div>
              <div class="form-group">
                <label class="form-label">NIK <span class="required">*</span></label>
                <input type="text" name="nik" class="form-control" maxlength="16" value="<?= htmlspecialchars($profil['nik'] ?? '') ?>" required placeholder="16 digit NIK">
                <div class="form-hint">Nomor Induk Kependudukan 16 digit</div>
              </div>
              <div class="form-group">
                <label class="form-label">No. HP</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-phone"></i></span>
                  <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($profil['no_hp'] ?? '') ?>" placeholder="08xx-xxxx-xxxx">
                </div>
              </div>
              <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">Alamat</label>
                <textarea name="alamat" class="form-control" rows="3" placeholder="Alamat lengkap sesuai KTP"><?= htmlspecialchars($profil['alamat'] ?? '') ?></textarea>
              </div>
            </div>

            <!-- Read-only info -->
            <div style="background:var(--gray-50);border-radius:var(--radius-sm);padding:14px;margin-bottom:18px;">
              <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;color:var(--gray-500);margin:0 0 10px;">Informasi Akun (tidak dapat diubah)</p>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div>
                  <div style="font-size:11px;color:var(--gray-500);">Username</div>
                  <div style="font-weight:600;font-size:13.5px;">@<?= htmlspecialchars($profil['username']) ?></div>
                </div>
                <div>
                  <div style="font-size:11px;color:var(--gray-500);">Status Akun</div>
                  <span class="badge <?= $profil['status']=='AKTIF'?'badge-success':'badge-danger' ?>"><?= $profil['status'] ?></span>
                </div>
              </div>
            </div>

            <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle"></i> Simpan Perubahan</button>
          </form>
        </div>
      </div>
    </div>

    <!-- Tab: Ganti Password -->
    <div id="panel-password" style="display:<?= $activeTab=='password'?'block':'none' ?>;">
      <div class="card">
        <div class="card-header-custom">
          <div>
            <h3 class="card-title-custom"><i class="bi bi-lock-fill" style="color:var(--primary);"></i> Ganti Password</h3>
            <p class="card-subtitle-custom">Pastikan gunakan password yang kuat dan mudah diingat</p>
          </div>
        </div>
        <div class="card-body-custom">
          <form method="POST" autocomplete="off">
            <?= csrfField() ?>
            <input type="hidden" name="tab" value="password">
            <div class="form-group">
              <label class="form-label">Password Lama <span class="required">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" name="pwd_lama" id="pOld" class="form-control" placeholder="Masukkan password lama" required>
                <button type="button" onclick="togglePwd('pOld','iOld')" style="border:1.5px solid var(--gray-300);border-left:none;border-radius:0 var(--radius-sm) var(--radius-sm) 0;background:var(--white);padding:0 12px;cursor:pointer;color:var(--gray-500);">
                  <i class="bi bi-eye" id="iOld"></i>
                </button>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Password Baru <span class="required">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-key"></i></span>
                <input type="password" name="pwd_baru" id="pNew" class="form-control" placeholder="Min. 6 karakter" required oninput="checkStrength(this.value)">
                <button type="button" onclick="togglePwd('pNew','iNew')" style="border:1.5px solid var(--gray-300);border-left:none;border-radius:0 var(--radius-sm) var(--radius-sm) 0;background:var(--white);padding:0 12px;cursor:pointer;color:var(--gray-500);">
                  <i class="bi bi-eye" id="iNew"></i>
                </button>
              </div>
              <!-- Password strength bar -->
              <div style="margin-top:6px;height:4px;background:var(--gray-100);border-radius:4px;overflow:hidden;">
                <div id="strengthBar" style="height:100%;width:0%;transition:width 0.3s,background 0.3s;border-radius:4px;"></div>
              </div>
              <div id="strengthText" style="font-size:11px;color:var(--gray-500);margin-top:3px;"></div>
            </div>
            <div class="form-group">
              <label class="form-label">Konfirmasi Password Baru <span class="required">*</span></label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
                <input type="password" name="pwd_ulang" id="pConf" class="form-control" placeholder="Ulangi password baru" required>
                <button type="button" onclick="togglePwd('pConf','iConf')" style="border:1.5px solid var(--gray-300);border-left:none;border-radius:0 var(--radius-sm) var(--radius-sm) 0;background:var(--white);padding:0 12px;cursor:pointer;color:var(--gray-500);">
                  <i class="bi bi-eye" id="iConf"></i>
                </button>
              </div>
            </div>

            <div style="background:var(--info-light);border:1px solid #bae6fd;border-radius:var(--radius-sm);padding:12px 14px;margin-bottom:18px;font-size:13px;color:#0369a1;">
              <i class="bi bi-shield-check"></i>
              <strong>Tips keamanan:</strong> Gunakan kombinasi huruf besar, huruf kecil, angka, dan simbol untuk password yang kuat.
            </div>

            <button type="submit" class="btn btn-warning"><i class="bi bi-key"></i> Ubah Password</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
@media (max-width: 768px) {
  .profil-grid { grid-template-columns: 1fr !important; }
}
</style>

<?php
$extraScript = <<<'JS'
<script>
function switchTab(tab) {
  ['profil','password'].forEach(t => {
    document.getElementById('panel-'+t).style.display = t===tab ? 'block' : 'none';
    const btn = document.getElementById('tab-'+t);
    if(t===tab) {
      btn.style.background='white'; btn.style.color='var(--dark)'; btn.style.boxShadow='var(--shadow-sm)';
    } else {
      btn.style.background='transparent'; btn.style.color='var(--gray-500)'; btn.style.boxShadow='none';
    }
  });
}
function togglePwd(inputId, iconId) {
  const i=document.getElementById(inputId), ic=document.getElementById(iconId);
  if(i.type==='password'){i.type='text';ic.className='bi bi-eye-slash';}
  else{i.type='password';ic.className='bi bi-eye';}
}
function checkStrength(val) {
  const bar=document.getElementById('strengthBar'), txt=document.getElementById('strengthText');
  let score=0;
  if(val.length>=6) score++;
  if(val.length>=10) score++;
  if(/[A-Z]/.test(val)) score++;
  if(/[0-9]/.test(val)) score++;
  if(/[^A-Za-z0-9]/.test(val)) score++;
  const colors=['#dc2626','#f59e0b','#f59e0b','#16a34a','#16a34a'];
  const labels=['Sangat Lemah','Lemah','Cukup','Kuat','Sangat Kuat'];
  bar.style.width=(score*20)+'%';
  bar.style.background=colors[score-1]||'#dc2626';
  txt.textContent=val?labels[score-1]||'':'';
  txt.style.color=colors[score-1]||'var(--gray-500)';
}
</script>
JS;
include "../config/layout_bottom.php";
?>
