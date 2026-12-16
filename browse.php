<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

$categories = get_categories();
$slugs      = array_column($categories, 'slug');

$q    = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60);
$type = valid_type($_GET['type'] ?? null);
$cat  = in_array($_GET['cat'] ?? '', $slugs, true) ? (string)$_GET['cat'] : '';
$loc  = mb_substr(trim((string)($_GET['loc'] ?? '')), 0, 60);
$stat = in_array($_GET['status'] ?? '', ['open', 'matched', 'reunited'], true) ? (string)$_GET['status'] : '';
$sort = (($_GET['sort'] ?? 'new') === 'old') ? 'old' : 'new';
$page = max(1, (int)($_GET['page'] ?? 1));

$filters = ['q' => $q, 'type' => $type, 'cat' => $cat, 'loc' => $loc, 'status' => $stat, 'sort' => $sort];
$places  = get_locations(50);
$total   = count_reports($filters);
$pages   = max(1, (int)ceil($total / ITEMS_PER_PAGE));
$page    = min($page, $pages);
$rows    = fetch_reports($filters, ITEMS_PER_PAGE, ($page - 1) * ITEMS_PER_PAGE);

$keep = array_filter(['q' => $q, 'type' => $type, 'cat' => $cat, 'loc' => $loc, 'status' => $stat, 'sort' => $sort === 'old' ? 'old' : ''], fn($v) => $v !== '' && $v !== null);
$chipUrl = fn(array $over) => url('browse.php') . '?' . http_build_query(array_filter(array_merge($keep, $over), fn($v) => $v !== '' && $v !== null));

render_header('Jelajahi Barang', ['active' => 'browse', 'description' => 'Telusuri seluruh laporan barang hilang dan ditemukan di ' . APP_NAME . ' (' . APP_CAMPUS_NAME . ').']);
?>
<section class="page-hero">
  <div class="container">
    <h1>Jelajahi Barang</h1>
    <p>Temukan dan filter seluruh laporan barang hilang maupun temuan di <?= e(APP_CAMPUS_NAME) ?>.</p>
  </div>
</section>

<div class="container">
  <form class="filter-panel js-live-search" method="get" action="<?= e(url('browse.php')) ?>" autocomplete="off">
    <div class="row g-2 g-lg-3 align-items-center">
      <div class="col-lg-4 position-relative">
        <input class="form-control" type="search" name="q" value="<?= e($q) ?>" maxlength="60" placeholder="Cari nama, warna, merek…" aria-label="Cari">
        <ul class="search-suggest" role="listbox"></ul>
      </div>
      <div class="col-lg-3">
        <div class="input-icon"><i class="bi bi-geo-alt"></i>
          <input class="form-control" type="text" name="loc" value="<?= e($loc) ?>" maxlength="60" list="locList" placeholder="Lokasi (mis. Kantin)" aria-label="Lokasi">
        </div>
        <datalist id="locList"><?php foreach ($places as $pl): ?><option value="<?= e($pl) ?>"><?php endforeach; ?></datalist>
      </div>
      <div class="col-6 col-lg-2">
        <select class="form-select" name="type" aria-label="Jenis">
          <option value="">Semua jenis</option>
          <option value="lost"  <?= $type === 'lost'  ? 'selected' : '' ?>>Hilang</option>
          <option value="found" <?= $type === 'found' ? 'selected' : '' ?>>Ditemukan</option>
        </select>
      </div>
      <div class="col-6 col-lg-3">
        <select class="form-select" name="cat" aria-label="Kategori">
          <option value="">Semua kategori</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= e($c['slug']) ?>" <?= $cat === $c['slug'] ? 'selected' : '' ?>><?= e($c['icon'] . ' ' . $c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-lg-3">
        <select class="form-select" name="status" aria-label="Status">
          <option value="">Semua status</option>
          <option value="open"     <?= $stat === 'open'     ? 'selected' : '' ?>>LOST / FOUND (aktif)</option>
          <option value="matched"  <?= $stat === 'matched'  ? 'selected' : '' ?>>MATCHED</option>
          <option value="reunited" <?= $stat === 'reunited' ? 'selected' : '' ?>>COMPLETED</option>
        </select>
      </div>
      <div class="col-6 col-lg-2">
        <select class="form-select" name="sort" aria-label="Urutkan">
          <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Terbaru</option>
          <option value="old" <?= $sort === 'old' ? 'selected' : '' ?>>Terlama</option>
        </select>
      </div>
      <div class="col-lg-2 offset-lg-5 d-grid">
        <button class="btn btn-glow" type="submit"><i class="bi bi-funnel me-1"></i>Terapkan</button>
      </div>
    </div>
  </form>

  <div class="cat-scroll mt-4">
    <a class="cat-chip<?= $cat === '' ? ' active' : '' ?>" href="<?= e($chipUrl(['cat' => ''])) ?>">Semua</a>
    <?php foreach ($categories as $c): ?>
      <a class="cat-chip<?= $cat === $c['slug'] ? ' active' : '' ?>" href="<?= e($chipUrl(['cat' => $c['slug']])) ?>">
        <?= e($c['icon'] . ' ' . $c['name']) ?> <small><?= (int)$c['total'] ?></small>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 my-4">
    <div class="text-muted">
      Menampilkan <strong class="text-dark"><?= number_format($total, 0, ',', '.') ?></strong> laporan
      <?php if ($q !== ''): ?>untuk "<strong class="text-dark"><?= e($q) ?></strong>"<?php endif; ?>
      <?php if ($loc !== ''): ?>di lokasi "<strong class="text-dark"><?= e($loc) ?></strong>"<?php endif; ?>
    </div>
    <?php if ($keep): ?>
      <a class="link-arrow" href="<?= e(url('browse.php')) ?>"><i class="bi bi-x-circle"></i> Hapus filter</a>
    <?php endif; ?>
  </div>

  <?php if ($rows): ?>
    <div class="row g-4 pb-4">
      <?php foreach ($rows as $r) render_item_card($r); ?>
    </div>
    <?php render_pagination($page, $pages, $keep); ?>
  <?php else: ?>
    <div class="empty-state mb-5">
      <div class="empty-icon"><i class="bi bi-search"></i></div>
      <h3 class="h5 fw-bold">Tidak ada laporan yang cocok</h3>
      <p class="text-muted mb-4">Coba kata kunci lain atau hapus beberapa filter.</p>
      <a class="btn btn-glow" href="<?= e(url('browse.php')) ?>">Tampilkan Semua</a>
    </div>
  <?php endif; ?>
</div>
<div class="pb-5"></div>
<?php render_footer();
