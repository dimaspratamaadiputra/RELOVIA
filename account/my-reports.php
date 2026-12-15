<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/reports.php';

require_login();
$u = auth_user();
$all  = get_user_reports((int)$u['id'], 200);
$tab  = valid_type($_GET['type'] ?? null);
$rows = $tab ? array_values(array_filter($all, fn($r) => $r['type'] === $tab)) : $all;
$mc   = match_counts_for_user((int)$u['id']);
$cnt  = ['lost' => 0, 'found' => 0];
foreach ($all as $r) $cnt[$r['type']]++;

render_account_start('Laporan Saya', 'reports');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <div class="seg" role="group" aria-label="Filter jenis">
    <a class="<?= !$tab ? 'active' : '' ?>" href="<?= e(url('account/my-reports.php')) ?>">Semua (<?= count($all) ?>)</a>
    <a class="<?= $tab === 'lost' ? 'active' : '' ?>" href="<?= e(url('account/my-reports.php?type=lost')) ?>">Hilang (<?= $cnt['lost'] ?>)</a>
    <a class="<?= $tab === 'found' ? 'active' : '' ?>" href="<?= e(url('account/my-reports.php?type=found')) ?>">Ditemukan (<?= $cnt['found'] ?>)</a>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-glow btn-sm" href="<?= e(url('pages/report-lost.php')) ?>"><i class="bi bi-plus-lg me-1"></i>Lapor Hilang</a>
    <a class="btn btn-outline-navy btn-sm" href="<?= e(url('pages/report-found.php')) ?>"><i class="bi bi-plus-lg me-1"></i>Lapor Temuan</a>
  </div>
</div>

<?php if ($rows): ?>
  <div class="panel p-0 overflow-hidden">
    <div class="table-responsive">
      <table class="table table-modern align-middle mb-0">
        <thead><tr><th>Barang</th><th>Status</th><th>Kejadian</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r):
            [$sl, $sc] = status_info($r['type'], $r['status']);
            $meta = ['user_id' => (int)$u['id'], 'status' => $r['status']];
            $img = item_image_url($r); ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-3">
                <span class="thumb grad-<?= gradient_index($r['category_name']) ?>"><?php if ($img): ?><img src="<?= e($img) ?>" alt="" loading="lazy"><?php else: ?><?= e($r['category_icon'] ?: '📦') ?><?php endif; ?></span>
                <div>
                  <a class="fw-bold text-decoration-none" href="<?= e(url('item.php?type=' . $r['type'] . '&id=' . (int)$r['id'])) ?>"><?= e(excerpt($r['title'], 44)) ?></a>
                  <div class="small text-muted"><span class="badge-soft <?= e($r['type']) ?> me-1"><?= e(type_label($r['type'])) ?></span><?= e($r['category_name']) ?> &middot; <code><?= e($r['tracking_code']) ?></code>
                    <?php if (!empty($mc[$r['type'] . ':' . $r['id']])): ?> <a class="match-chip" href="<?= e(url('item.php?type=' . $r['type'] . '&id=' . (int)$r['id'] . '#rekomendasi')) ?>"><i class="bi bi-stars"></i><?= (int)$mc[$r['type'] . ':' . $r['id']] ?> rekomendasi</a><?php endif; ?></div>
                </div>
              </div>
            </td>
            <td>
              <form method="post" action="<?= e(url('pages/report-action.php')) ?>" class="d-flex gap-1 align-items-center">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="set_status"><input type="hidden" name="type" value="<?= e($r['type']) ?>">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return" value="account/my-reports.php">
                <select class="form-select form-select-sm status-select status-<?= e($sc) ?>" name="status" aria-label="Status" data-autosubmit>
                  <?php foreach (status_options($r['type'], allowed_statuses()) as $val => $label): ?>
                    <option value="<?= e($val) ?>" <?= $r['status'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                  <?php if (!in_array($r['status'], allowed_statuses(), true)): ?><option value="<?= e($r['status']) ?>" selected disabled><?= e($sl) ?></option><?php endif; ?>
                </select>
                <noscript><button class="btn btn-sm btn-outline-navy" type="submit">OK</button></noscript>
              </form>
            </td>
            <td class="small text-muted text-nowrap"><?= e(format_date_id($r['event_date'])) ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-navy" href="<?= e(url('item.php?type=' . $r['type'] . '&id=' . (int)$r['id'])) ?>" title="Lihat"><i class="bi bi-eye"></i></a>
              <?php if (can_edit_report($meta)): ?>
                <a class="btn btn-sm btn-outline-navy" href="<?= e(url('pages/report-edit.php?type=' . $r['type'] . '&id=' . (int)$r['id'])) ?>" title="Edit"><i class="bi bi-pencil-square"></i></a>
              <?php else: ?>
                <button class="btn btn-sm btn-outline-secondary" disabled title="Terkunci (COMPLETED)"><i class="bi bi-lock"></i></button>
              <?php endif; ?>
              <?php if (can_delete_report($meta)): ?>
                <form method="post" action="<?= e(url('pages/report-action.php')) ?>" class="d-inline" data-confirm="Hapus laporan &quot;<?= e($r['title']) ?>&quot; secara permanen?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete"><input type="hidden" name="type" value="<?= e($r['type']) ?>">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return" value="account/my-reports.php">
                  <button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus"><i class="bi bi-trash"></i></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <p class="small text-muted mt-3"><i class="bi bi-info-circle me-1"></i>Laporan MATCHED/COMPLETED hanya dapat dihapus admin. Status MATCHED diatur admin/sistem pencocokan.</p>
<?php else: ?>
  <div class="empty-state">
    <div class="empty-icon"><i class="bi bi-collection"></i></div>
    <h2 class="h5 fw-bold">Belum ada laporan</h2>
    <p class="text-muted mb-4">Laporan yang Anda buat akan muncul di sini dan bisa diedit atau dihapus kapan saja.</p>
    <a class="btn btn-glow" href="<?= e(url('pages/report-lost.php')) ?>">Buat Laporan Pertama</a>
  </div>
<?php endif; ?>
<?php render_account_end();
