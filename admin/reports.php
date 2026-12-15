<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/reports.php';
require_once __DIR__ . '/../includes/admin_layout.php';

require_admin();

$categories = get_categories();
$catIds     = array_map(fn($c) => (int)$c['id'], $categories);
$hasVer     = schema_has_report_verification();

$f = [
    'q'           => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60),
    'type'        => valid_type($_GET['type'] ?? null) ?? '',
    'category_id' => in_array((int)($_GET['category_id'] ?? 0), $catIds, true) ? (int)$_GET['category_id'] : 0,
    'status'      => in_array($_GET['status'] ?? '', admin_statuses(), true) ? (string)$_GET['status'] : '',
    'verified'    => in_array($_GET['verified'] ?? '', ['1', '0'], true) ? (string)$_GET['verified'] : '',
    'sort'        => ($_GET['sort'] ?? 'new') === 'old' ? 'old' : 'new',
];

$total = admin_count_reports($f);
$pages = max(1, (int)ceil($total / USERS_PER_PAGE));
$page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
$rows  = admin_list_reports($f, USERS_PER_PAGE, ($page - 1) * USERS_PER_PAGE);

$keep = array_filter([
    'q'           => $f['q'],
    'type'        => $f['type'],
    'category_id' => $f['category_id'] ?: '',
    'status'      => $f['status'],
    'verified'    => $f['verified'],
    'sort'        => $f['sort'] === 'old' ? 'old' : '',
], fn($v) => $v !== '');

$ret = 'admin/reports.php' . ($keep || $page > 1 ? '?' . http_build_query(array_merge($keep, $page > 1 ? ['page' => $page] : [])) : '');
$activeMenu = $f['verified'] === '0' && $f['status'] === '' && $f['q'] === '' && $f['type'] === '' && $f['category_id'] === 0 ? 'verify' : 'reports';

render_admin_start('Manajemen Laporan', $activeMenu, ['subtitle' => 'Cari, filter, verifikasi, ubah status, dan hapus laporan palsu']);
?>

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <div class="seg flex-wrap" role="group" aria-label="Filter cepat laporan">
    <a class="<?= $f['verified'] === '' && $f['status'] === '' ? 'active' : '' ?>" href="<?= e(url('admin/reports.php')) ?>">Semua</a>
    <?php if ($hasVer): ?>
      <a class="<?= $f['verified'] === '0' ? 'active' : '' ?>" href="<?= e(url('admin/reports.php?verified=0')) ?>">Belum Verifikasi</a>
      <a class="<?= $f['verified'] === '1' ? 'active' : '' ?>" href="<?= e(url('admin/reports.php?verified=1')) ?>">Terverifikasi</a>
    <?php endif; ?>
    <a class="<?= $f['status'] === 'open' ? 'active' : '' ?>" href="<?= e(url('admin/reports.php?status=open')) ?>">Aktif</a>
    <a class="<?= $f['status'] === 'matched' ? 'active' : '' ?>" href="<?= e(url('admin/reports.php?status=matched')) ?>">Matched</a>
    <a class="<?= $f['status'] === 'reunited' ? 'active' : '' ?>" href="<?= e(url('admin/reports.php?status=reunited')) ?>">Dikembalikan</a>
    <a class="<?= $f['status'] === 'closed' ? 'active' : '' ?>" href="<?= e(url('admin/reports.php?status=closed')) ?>">Closed</a>
  </div>
  <div class="small text-muted"><?= number_format($total, 0, ',', '.') ?> laporan ditemukan</div>
</div>

<form class="admin-filter-card mb-4" method="get" action="<?= e(url('admin/reports.php')) ?>">
  <div class="row g-2 align-items-center">
    <div class="col-lg-4">
      <input class="form-control" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Cari judul, kode lacak, pelapor, lokasi…" maxlength="60">
    </div>
    <div class="col-6 col-md-3 col-lg-2">
      <select class="form-select" name="type" aria-label="Jenis">
        <option value="">Semua jenis</option>
        <option value="lost" <?= $f['type'] === 'lost' ? 'selected' : '' ?>>Hilang</option>
        <option value="found" <?= $f['type'] === 'found' ? 'selected' : '' ?>>Ditemukan</option>
      </select>
    </div>
    <div class="col-6 col-md-3 col-lg-2">
      <select class="form-select" name="category_id" aria-label="Kategori">
        <option value="">Semua kategori</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $f['category_id'] === (int)$c['id'] ? 'selected' : '' ?>>
            <?= e(($c['icon'] ?: '📦') . ' ' . $c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-3 col-lg-2">
      <select class="form-select" name="status" aria-label="Status">
        <option value="">Semua status</option>
        <option value="open" <?= $f['status'] === 'open' ? 'selected' : '' ?>>LOST / FOUND</option>
        <option value="matched" <?= $f['status'] === 'matched' ? 'selected' : '' ?>>MATCHED</option>
        <option value="reunited" <?= $f['status'] === 'reunited' ? 'selected' : '' ?>>COMPLETED</option>
        <option value="closed" <?= $f['status'] === 'closed' ? 'selected' : '' ?>>CLOSED</option>
      </select>
    </div>
    <?php if ($hasVer): ?>
    <div class="col-6 col-md-3 col-lg-2">
      <select class="form-select" name="verified" aria-label="Verifikasi">
        <option value="">Semua verifikasi</option>
        <option value="1" <?= $f['verified'] === '1' ? 'selected' : '' ?>>Terverifikasi</option>
        <option value="0" <?= $f['verified'] === '0' ? 'selected' : '' ?>>Belum Verifikasi</option>
      </select>
    </div>
    <?php endif; ?>
    <div class="col-6 col-md-3 col-lg-2">
      <select class="form-select" name="sort" aria-label="Urutkan">
        <option value="new" <?= $f['sort'] === 'new' ? 'selected' : '' ?>>Terbaru</option>
        <option value="old" <?= $f['sort'] === 'old' ? 'selected' : '' ?>>Terlama</option>
      </select>
    </div>
    <div class="col-6 col-md-auto d-flex gap-2 ms-lg-auto">
      <button class="btn btn-glow" type="submit"><i class="bi bi-funnel me-1"></i>Terapkan</button>
      <?php if ($keep): ?>
        <a class="btn btn-outline-navy" href="<?= e(url('admin/reports.php')) ?>" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
      <?php endif; ?>
    </div>
  </div>
</form>

<div class="panel p-0 overflow-hidden">
  <div class="table-responsive">
    <table class="table table-modern align-middle mb-0">
      <thead>
        <tr>
          <th>Barang &amp; Kode</th>
          <th>Kategori</th>
          <th>Pelapor</th>
          <th>Verifikasi</th>
          <th>Status</th>
          <th>Dibuat</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r):
          $img = item_image_url($r);
          $isVerified = (int)($r['is_verified'] ?? 0) === 1;
      ?>
        <tr>
          <td>
            <div class="d-flex align-items-center gap-3">
              <div class="report-thumb-sm grad-<?= gradient_index((string)$r['category_id']) ?>">
                <?php if ($img): ?>
                  <img src="<?= e($img) ?>" alt="">
                <?php else: ?>
                  <span><?= e($r['category_icon'] ?: '📦') ?></span>
                <?php endif; ?>
              </div>
              <div class="min-w-0">
                <a class="fw-bold text-decoration-none d-block" href="<?= e(url('item.php?type=' . $r['type'] . '&id=' . (int)$r['id'])) ?>">
                  <?= e(excerpt($r['title'], 44)) ?>
                </a>
                <div class="small text-muted">
                  <span class="badge-soft <?= e($r['type']) ?> me-1"><?= e(type_label($r['type'])) ?></span>
                  <code><?= e($r['tracking_code']) ?></code> &middot; <?= e(excerpt($r['location'], 26)) ?>
                </div>
              </div>
            </div>
          </td>
          <td class="small text-nowrap"><?= e(($r['category_icon'] ?: '📦') . ' ' . $r['category_name']) ?></td>
          <td class="small">
            <div class="fw-semibold"><?= e($r['owner_name'] ?? '-') ?></div>
            <?php if (!$r['user_id']): ?><span class="text-muted xsmall">(tanpa akun)</span><?php endif; ?>
          </td>
          <td>
            <?php if ($isVerified): ?>
              <span class="badge-verified"><i class="bi bi-patch-check-fill"></i>Terverifikasi</span>
            <?php else: ?>
              <span class="badge-unverified"><i class="bi bi-hourglass-split"></i>Belum</span>
            <?php endif; ?>
          </td>
          <td>
            <form method="post" action="<?= e(url('pages/report-action.php')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="set_status">
              <input type="hidden" name="type" value="<?= e($r['type']) ?>">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="return" value="<?= e($ret) ?>">
              <select class="form-select form-select-sm status-select status-<?= e(status_info($r['type'], $r['status'])[1]) ?>" name="status" aria-label="Status" data-modal-autosubmit>
                <?php foreach (status_options($r['type'], admin_statuses()) as $val => $label): ?>
                  <option value="<?= e($val) ?>" <?= $r['status'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </td>
          <td class="small text-muted text-nowrap"><?= e(format_datetime_id($r['created_at'])) ?></td>
          <td class="text-end text-nowrap">
            <?php if ($hasVer): ?>
              <form method="post" action="<?= e(url('pages/report-action.php')) ?>" class="d-inline"
                    data-modal-confirm="<?= $isVerified ? 'Batalkan status verifikasi untuk laporan &quot;' . e($r['title']) . '&quot;?' : 'Verifikasi keaslian laporan &quot;' . e($r['title']) . '&quot;?' ?>"
                    data-modal-title="<?= $isVerified ? 'Batalkan Verifikasi' : 'Verifikasi Laporan' ?>"
                    data-modal-btn="<?= $isVerified ? 'Batalkan' : 'Verifikasi' ?>"
                    data-modal-variant="<?= $isVerified ? 'warning' : 'success' ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $isVerified ? 'unverify' : 'verify' ?>">
                <input type="hidden" name="type" value="<?= e($r['type']) ?>">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="return" value="<?= e($ret) ?>">
                <button class="btn btn-sm <?= $isVerified ? 'btn-outline-secondary' : 'btn-outline-success' ?>" type="submit" title="<?= $isVerified ? 'Batalkan verifikasi' : 'Verifikasi laporan' ?>">
                  <i class="bi <?= $isVerified ? 'bi-patch-minus' : 'bi-patch-check' ?>"></i>
                </button>
              </form>
            <?php endif; ?>

            <a class="btn btn-sm btn-outline-navy" href="<?= e(url('pages/report-edit.php?type=' . $r['type'] . '&id=' . (int)$r['id'])) ?>" title="Edit laporan">
              <i class="bi bi-pencil-square"></i>
            </a>

            <button class="btn btn-sm btn-outline-warning" type="button" title="Hapus laporan palsu / spam"
                    data-fake-delete
                    data-type="<?= e($r['type']) ?>"
                    data-id="<?= (int)$r['id'] ?>"
                    data-code="<?= e($r['tracking_code']) ?>"
                    data-title="<?= e($r['title']) ?>"
                    data-return="<?= e($ret) ?>">
              <i class="bi bi-shield-x"></i>
            </button>

            <form method="post" action="<?= e(url('pages/report-action.php')) ?>" class="d-inline"
                  data-modal-confirm="Hapus laporan &quot;<?= e($r['title']) ?>&quot; secara permanen?"
                  data-modal-title="Hapus Laporan"
                  data-modal-btn="Hapus Permanen"
                  data-modal-variant="danger">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="type" value="<?= e($r['type']) ?>">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="return" value="<?= e($ret) ?>">
              <button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus permanen"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="7" class="text-center text-muted py-5">Tidak ada laporan yang cocok dengan filter.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_pagination($page, $pages, $keep, 'admin/reports.php'); ?>
<?php render_admin_end();
