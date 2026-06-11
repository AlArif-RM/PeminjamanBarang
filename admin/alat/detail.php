<?php
// admin/alat/detail.php
// Halaman detail unit alat dalam satu grup (kategori + nama + harga)
// Fitur: filter kondisi, filter status, filter ID, checkbox pilih semua
require_once "../../config/auth_check.php";
requireRole("ADMIN");

// ─── Ambil parameter grup alat dari URL ─────────────────────────────────────
$id_katagori  = $_GET["id_katagori"]  ?? "";
$nama_alat  = $_GET["nama_alat"]  ?? "";
$harga_alat = $_GET["harga_alat"] ?? "";

if ($id_katagori == "" || $nama_alat == "" || $harga_alat == "") {
    die("Parameter tidak lengkap!");
}

// ─── Parameter filter tambahan ────────────────────────────────────────────────
$filterKondisi = $_GET["kondisi"]   ?? "";  // BAIK / RUSAK
$filterStatus  = $_GET["status"]    ?? "";  // tersedia / dipinjam / hilang
$filterIdMin   = $_GET["id_min"]    ?? "";  // filter ID mulai dari
$filterIdMax   = $_GET["id_max"]    ?? "";  // filter ID sampai

// ─── Bangun query dengan filter dinamis ───────────────────────────────────────
$sql    = "SELECT * FROM alat WHERE id_katagori=? AND nama_alat=? AND harga_alat=?";
$params = [$id_katagori, $nama_alat, $harga_alat];

// Tambah filter kondisi jika dipilih
if (in_array($filterKondisi, ['BAIK','RUSAK'])) {
    $sql .= " AND kondisi=?";
    $params[] = $filterKondisi;
}

// Tambah filter status jika dipilih
if (in_array($filterStatus, ['tersedia','dipinjam','hilang'])) {
    $sql .= " AND status=?";
    $params[] = $filterStatus;
}

// Tambah filter rentang ID jika diisi
if ($filterIdMin !== '' && is_numeric($filterIdMin)) {
    $sql .= " AND id_alat >= ?";
    $params[] = (int)$filterIdMin;
}
if ($filterIdMax !== '' && is_numeric($filterIdMax)) {
    $sql .= " AND id_alat <= ?";
    $params[] = (int)$filterIdMax;
}

$sql .= " ORDER BY id_alat ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$dataAlat = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ─── Hitung semua unit tanpa filter untuk info ringkasan ──────────────────────
$stmtAll = $pdo->prepare("SELECT COUNT(*) FROM alat WHERE id_katagori=? AND nama_alat=? AND harga_alat=?");
$stmtAll->execute([$id_katagori, $nama_alat, $harga_alat]);
$totalAll = (int)$stmtAll->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Alat – <?= htmlspecialchars($nama_alat) ?></title>
    <link rel="stylesheet" href="../../assets/css/bootstrap-mini.css">
    <link rel="stylesheet" href="../../assets/css/bootstrap-icons-offline.css">
    <style>
      /* Style tambahan untuk filter bar dan tabel */
      .filter-card {
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: .5rem;
        padding: 16px 20px;
        margin-bottom: 16px;
      }
      .filter-label {
        font-size: 11px;
        font-weight: 700;
        color: #6c757d;
        text-transform: uppercase;
        letter-spacing: .5px;
        margin-bottom: 4px;
        display: block;
      }
      /* Checkbox select-all styling */
      .check-all-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 10px;
        padding: 8px 12px;
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        border-radius: .375rem;
        font-size: 13px;
        font-weight: 600;
        color: #0369a1;
      }
      .selected-count {
        font-size: 12px;
        color: #6c757d;
        margin-left: 8px;
      }
    </style>
</head>

<body class="bg-light">
<div class="container py-4">

    <!-- ─── Header ──────────────────────────────────────────────────────────── -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0">
                <i class="bi bi-eye"></i> Detail Alat
            </h4>
            <small class="text-muted">
                Grup: <b><?= htmlspecialchars($nama_alat) ?></b> |
                Rp <?= number_format($harga_alat, 0, ',', '.') ?> |
                Total: <b><?= $totalAll ?> unit</b>
                <?php if (count($dataAlat) < $totalAll): ?>
                  <span class="badge bg-warning text-dark" style="font-size:10px;">
                    Filter aktif: menampilkan <?= count($dataAlat) ?>
                  </span>
                <?php endif; ?>
            </small>
        </div>
        <a href="list.php" class="btn btn-dark btn-sm">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <?php if (isset($_SESSION["flash"])): ?>
        <div class="alert alert-info alert-dismissible fade show">
            <?= $_SESSION["flash"] ?>
            <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
        </div>
        <?php unset($_SESSION["flash"]); ?>
    <?php endif; ?>

    <!-- ─── Panel Filter ─────────────────────────────────────────────────── -->
    <div class="filter-card shadow-sm">
      <form method="GET">
        <!-- Pertahankan parameter grup alat -->
        <input type="hidden" name="id_katagori"  value="<?= $id_katagori ?>">
        <input type="hidden" name="nama_alat"  value="<?= htmlspecialchars($nama_alat) ?>">
        <input type="hidden" name="harga_alat" value="<?= $harga_alat ?>">

        <div class="row g-2 align-items-end">
          <!-- Filter kondisi -->
          <div class="col-auto">
            <label class="filter-label"><i class="bi bi-heart-pulse-fill"></i> Kondisi</label>
            <select name="kondisi" class="form-select form-select-sm" style="min-width:120px;">
              <option value="">Semua</option>
              <option value="BAIK"  <?= $filterKondisi === 'BAIK'  ? 'selected' : '' ?>>BAIK</option>
              <option value="RUSAK" <?= $filterKondisi === 'RUSAK' ? 'selected' : '' ?>>RUSAK</option>
            </select>
          </div>

          <!-- Filter status -->
          <div class="col-auto">
            <label class="filter-label"><i class="bi bi-toggles"></i> Status</label>
            <select name="status" class="form-select form-select-sm" style="min-width:130px;">
              <option value="">Semua</option>
              <option value="tersedia" <?= $filterStatus === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
              <option value="dipinjam" <?= $filterStatus === 'dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
              <option value="hilang"   <?= $filterStatus === 'hilang'   ? 'selected' : '' ?>>Hilang</option>
            </select>
          </div>

          <!-- Filter rentang ID -->
          <div class="col-auto">
            <label class="filter-label"><i class="bi bi-hash"></i> ID dari</label>
            <input type="number" name="id_min" class="form-control form-control-sm"
                   style="width:90px;" placeholder="Min"
                   value="<?= htmlspecialchars($filterIdMin) ?>">
          </div>
          <div class="col-auto">
            <label class="filter-label">ID sampai</label>
            <input type="number" name="id_max" class="form-control form-control-sm"
                   style="width:90px;" placeholder="Max"
                   value="<?= htmlspecialchars($filterIdMax) ?>">
          </div>

          <!-- Tombol filter -->
          <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">
              <i class="bi bi-funnel"></i> Filter
            </button>
            <a href="detail.php?id_katagori=<?= $id_katagori ?>&nama_alat=<?= urlencode($nama_alat) ?>&harga_alat=<?= $harga_alat ?>"
               class="btn btn-outline-secondary btn-sm">
              <i class="bi bi-arrow-clockwise"></i> Reset
            </a>
          </div>
        </div>
      </form>
    </div>

    <!-- ─── Form Aksi Bulk ───────────────────────────────────────────────── -->
    <form method="POST" action="aksi.php" id="formAksi">
        <input type="hidden" name="id_katagori"  value="<?= $id_katagori ?>">
        <input type="hidden" name="nama_alat"  value="<?= htmlspecialchars($nama_alat) ?>">
        <input type="hidden" name="harga_alat" value="<?= $harga_alat ?>">

        <div class="card shadow border-0 rounded-4">
            <div class="card-body">

                <!-- Checkbox Pilih Semua -->
                <?php if (!empty($dataAlat)): ?>
                <div class="check-all-wrap">
                  <input type="checkbox" id="checkAll" onchange="toggleAll(this)"
                         style="width:16px;height:16px;cursor:pointer;">
                  <label for="checkAll" style="cursor:pointer;margin:0;">
                    Pilih Semua (<span id="totalCount"><?= count($dataAlat) ?></span> unit tampil)
                  </label>
                  <span class="selected-count" id="selectedCount">0 dipilih</span>
                </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-dark text-center">
                            <tr>
                                <th style="width:50px;">Pilih</th>
                                <th>ID Alat</th>
                                <th>Kondisi</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dataAlat)): ?>
                              <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                  <i class="bi bi-inbox" style="font-size:24px;display:block;margin-bottom:6px;"></i>
                                  Tidak ada data yang sesuai filter
                                </td>
                              </tr>
                            <?php else: ?>
                            <?php foreach ($dataAlat as $b): ?>
                            <tr>
                                <td class="text-center">
                                    <!-- Checkbox per unit, pantau perubahan untuk counter -->
                                    <input type="checkbox"
                                           name="id_alat[]"
                                           value="<?= $b["id_alat"] ?>"
                                           class="item-check"
                                           onchange="updateCount()"
                                           style="width:16px;height:16px;cursor:pointer;">
                                </td>
                                <td class="text-center">
                                    <code style="font-size:12px;">#<?= $b["id_alat"] ?></code>
                                </td>
                                <td class="text-center">
                                    <?php
                                    // Warna badge kondisi
                                    $kondisiBg = match($b["kondisi"]) {
                                        'BAIK'  => 'success',
                                        'RUSAK' => 'danger',
                                        default => 'secondary'
                                    };
                                    ?>
                                    <span class="badge bg-<?= $kondisiBg ?>">
                                        <?= htmlspecialchars($b["kondisi"]) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php
                                    // Warna badge status
                                    $statusBg = match($b["status"]) {
                                        'tersedia' => 'primary',
                                        'dipinjam' => 'warning text-dark',
                                        'hilang'   => 'dark',
                                        default    => 'secondary'
                                    };
                                    ?>
                                    <span class="badge bg-<?= $statusBg ?>">
                                        <?= htmlspecialchars($b["status"]) ?>
                                    </span>
                                </td>
                                <td class="text-center" style="font-size:12.5px;">
                                    <?= $b["created_at"] ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- ─── Tombol Aksi Bulk ─────────────────────────────── -->
                <?php if (!empty($dataAlat)): ?>
                <div class="d-flex flex-wrap justify-content-end gap-2 mt-3">
                    <button type="submit" name="aksi" value="edit_pilih"
                            class="btn btn-primary btn-sm"
                            onclick="return cekPilihan(this)">
                        <i class="bi bi-pencil"></i> Edit Pilih
                    </button>
                    <button type="submit" name="aksi" value="hapus_pilih"
                            class="btn btn-danger btn-sm"
                            onclick="return cekPilihan(this) && confirm('Yakin hapus alat yang dipilih?')">
                        <i class="bi bi-trash"></i> Hapus Pilih
                    </button>
                    <button type="submit" name="aksi" value="edit_semua"
                            class="btn btn-warning btn-sm">
                        <i class="bi bi-pencil-square"></i> Edit Semua
                    </button>
                    <button type="submit" name="aksi" value="hapus_semua"
                            class="btn btn-dark btn-sm"
                            onclick="return confirm('Yakin hapus semua alat dalam grup ini?')">
                        <i class="bi bi-trash3"></i> Hapus Semua
                    </button>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </form>

</div>

<script>
// ─── Checkbox: pilih semua / batalkan semua ───────────────────────────────────
function toggleAll(source) {
    document.querySelectorAll('.item-check').forEach(cb => cb.checked = source.checked);
    updateCount();
}

// ─── Update counter terpilih ─────────────────────────────────────────────────
function updateCount() {
    const total    = document.querySelectorAll('.item-check').length;
    const checked  = document.querySelectorAll('.item-check:checked').length;
    const countEl  = document.getElementById('selectedCount');
    const checkAll = document.getElementById('checkAll');
    if (countEl) countEl.textContent = checked + ' dipilih';
    if (checkAll) {
        checkAll.checked       = checked === total && total > 0;
        checkAll.indeterminate = checked > 0 && checked < total;
    }
}

// ─── Validasi: minimal 1 harus dipilih sebelum Edit/Hapus Pilih ──────────────
function cekPilihan(btn) {
    const checked = document.querySelectorAll('.item-check:checked').length;
    if (checked === 0) {
        alert('Pilih minimal 1 alat terlebih dahulu!');
        return false;
    }
    return true;
}
</script>
</body>
</html>
