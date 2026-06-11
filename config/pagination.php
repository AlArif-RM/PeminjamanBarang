<?php
// Simple pagination helper

function pg_per_page(int $default = 10, array $allowed = [10,20,50,100]): int {
  $pp = isset($_GET['per_page']) ? (int)$_GET['per_page'] : $default;
  if (!in_array($pp, $allowed, true)) $pp = $default;
  return $pp;
}

function pg_page(int $default = 1): int {
  $p = isset($_GET['page']) ? (int)$_GET['page'] : $default;
  return max(1, $p);
}

function pg_query(array $overrides = [], array $remove = []): string {
  $q = $_GET;
  foreach ($remove as $k) unset($q[$k]);
  foreach ($overrides as $k => $v) {
    if ($v === null || $v === '') unset($q[$k]);
    else $q[$k] = $v;
  }
  $qs = http_build_query($q);
  return $qs ? ('?' . $qs) : '';
}

function pg_render_per_page(string $action, int $per_page, array $allowed = [10,20,50,100], array $keep = []): string {
  // $keep: extra hidden inputs for existing filters (e.g. search)
  ob_start();
  ?>
  <form method="get" action="<?= htmlspecialchars($action) ?>" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
    <?php foreach ($keep as $k => $v): ?>
      <input type="hidden" name="<?= htmlspecialchars($k) ?>" value="<?= htmlspecialchars((string)$v) ?>">
    <?php endforeach; ?>
    <label style="font-size:13px;color:var(--gray-600);font-weight:700;">Tampilkan</label>
    <select class="form-select" name="per_page" onchange="this.form.submit()" style="width:auto;min-width:92px;">
      <?php foreach ($allowed as $opt): ?>
        <option value="<?= (int)$opt ?>" <?= $per_page===$opt?'selected':'' ?>><?= (int)$opt ?></option>
      <?php endforeach; ?>
    </select>
    <span style="font-size:13px;color:var(--gray-600);font-weight:700;">data</span>
  </form>
  <?php
  return ob_get_clean();
}

function pg_render_links(int $total, int $page, int $per_page, int $max_buttons = 7): string {
  $total_pages = (int)ceil(max(0,$total) / max(1,$per_page));
  if ($total_pages <= 1) return '';

  $page = min($page, $total_pages);

  $half = (int)floor($max_buttons/2);
  $start = max(1, $page - $half);
  $end   = min($total_pages, $start + $max_buttons - 1);
  $start = max(1, $end - $max_buttons + 1);

  ob_start();
  ?>
  <nav aria-label="Pagination" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
    <div style="font-size:13px;color:var(--gray-600);font-weight:700;">
      Halaman <?= (int)$page ?> dari <?= (int)$total_pages ?> (Total <?= (int)$total ?> data)
    </div>
    <ul class="pagination" style="margin:0;">
      <?php $prev = $page-1; $next=$page+1; ?>
      <li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= pg_query(['page'=>$prev]) ?>">&laquo;</a></li>
      <?php for($i=$start;$i<=$end;$i++): ?>
        <li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="<?= pg_query(['page'=>$i]) ?>"><?= $i ?></a></li>
      <?php endfor; ?>
      <li class="page-item <?= $page>=$total_pages?'disabled':'' ?>"><a class="page-link" href="<?= pg_query(['page'=>$next]) ?>">&raquo;</a></li>
    </ul>
  </nav>
  <?php
  return ob_get_clean();
}
