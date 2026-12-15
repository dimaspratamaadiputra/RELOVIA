<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/admin_layout.php';

require_admin();

$actions = admin_log_actions();
$admins  = admin_list_admins();
$adminIds = array_map(fn($a) => (int)$a['id'], $admins);

$f = [
    'q'         => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60),
    'action'    => in_array($_GET['action'] ?? '', $actions, true) ? (string)$_GET['action'] : '',
    'admin_id'  => in_array((int)($_GET['admin_id'] ?? 0), $adminIds, true) ? (int)$_GET['admin_id'] : 0,
    'date_from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['date_from'] ?? '')) ? (string)$_GET['date_from'] : '',
    'date_to'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['date_to'] ?? '')) ? (string)$_GET['date_to'] : '',
];

$total = admin_count_logs($f);
$pages = max(1, (int)ceil($total / ACTIVITY_PER_PAGE));
$page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
$rows  = admin_list_logs($f, ACTIVITY_PER_PAGE, ($page - 1) * ACTIVITY_PER_PAGE);
$keep  = array_filter($f, fn($v) => $v !== '' && $v !== 0);

render_admin_start('Riwayat Aktivitas Admin', 'logs', ['subtitle' => 'Jejak audit lengkap seluruh tindakan administrator']);
?>

<form class="admin-filter-card mb-4" method="get" action="<?= e(url('admin/logs.php')) ?>">
  <div class="row g-2 align-items-end">
    <div class="col-lg-3">
      <label class="form-label xsmall fw-bold text-muted mb-1" for="logQ">Kata Kunci</label>
      <input class="form-control" id="logQ" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Cari keterangan, IP, admin…" maxlength="60">
    </div>
    <div class="col-6 col-lg-3">
      <label class="form-label xsmall fw-bold text-muted mb-1" for="logAction">Jenis Aksi</label>
      <select class="form-select" id="logAction" name="action">
        <option value="">Semua aksi</option>
        <?php foreach ($actions as $act): [$lbl] = admin_log_meta($act); ?>
          <option value="<?= e($act) ?>" <?= $f['action'] === $act ? 'selected' : '' ?>><?= e($lbl) ?> (<?= e($act) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-lg-2">
      <label class="form-label xsmall fw-bold text-muted mb-1" for="logAdmin">Admin</label>
      <select class="form-select" id="logAdmin" name="admin_id">
        <option value="">Semua admin</option>
        <?php foreach ($admins as $a): ?>
          <option value="<?= (int)$a['id'] ?>" <?= $f['admin_id'] === (int)$a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-lg-2">
      <label class="form-label xsmall fw-bold text-muted mb-1" for="logFrom">Dari Tanggal</label>
      <input class="form-control" id="logFrom" type="date" name="date_from" value="<?= e($f['date_from']) ?>">
    </div>
    <div class="col-6 col-lg-2">
      <label class="form-label xsmall fw-bold text-muted mb-1" for="logTo">Sampai Tanggal</label>
      <input class="form-control" id="logTo" type="date" name="date_to" value="<?= e($f['date_to']) ?>">
    </div>
    <div class="col-12 d-flex justify-content-between align-items-center pt-1">
      <div class="small text-muted"><?= number_format($total, 0, ',', '.') ?> catatan aktivitas tercatat.</div>
      <div class="d-flex gap-2">
        <?php if ($keep): ?>
          <a class="btn btn-outline-navy btn-sm" href="<?= e(url('admin/logs.php')) ?>"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</a>
        <?php endif; ?>
        <button class="btn btn-glow btn-sm" type="submit"><i class="bi bi-funnel me-1"></i>Filter Log</button>
      </div>
    </div>
  </div>
</form>

<div class="panel p-0 overflow-hidden">
  <div class="table-responsive">
    <table class="table table-modern align-middle mb-0">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>Admin</th>
          <th>Tindakan</th>
          <th>Target</th>
          <th>Keterangan</th>
          <th>IP Address</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $l): [$aLabel, $aIcon, $aColor] = admin_log_meta($l['action']); ?>
        <tr>
          <td class="small text-muted text-nowrap"><?= e(format_datetime_id($l['created_at'])) ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <?= avatar_html(['name' => $l['admin_name'] ?? '?', 'avatar' => $l['admin_avatar'] ?? null], 30) ?>
              <div class="small">
                <div class="fw-bold"><?= e($l['admin_name'] ?? 'Sistem') ?></div>
                <?php if (!empty($l['admin_email'])): ?><div class="xsmall text-muted"><?= e($l['admin_email']) ?></div><?php endif; ?>
              </div>
            </div>
          </td>
          <td class="text-nowrap">
            <span class="badge-soft tl-<?= e($aColor) ?>"><i class="bi <?= e($aIcon) ?>"></i><?= e($aLabel) ?></span>
          </td>
          <td class="small text-nowrap">
            <?php if (!empty($l['target_table'])): ?>
              <code><?= e($l['target_table']) ?><?= $l['target_id'] !== null ? '#' . (int)$l['target_id'] : '' ?></code>
            <?php else: ?>
              <span class="text-muted">&mdash;</span>
            <?php endif; ?>
          </td>
          <td class="small"><?= e($l['details'] ?? '-') ?></td>
          <td class="small text-muted text-nowrap"><code><?= e($l['ip_address'] ?? '-') ?></code></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="6" class="text-center text-muted py-5">Belum ada aktivitas admin yang cocok.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_pagination($page, $pages, $keep, 'admin/logs.php'); ?>
<?php render_admin_end();
