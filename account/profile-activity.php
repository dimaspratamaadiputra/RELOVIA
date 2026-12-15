<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$uid   = (int)auth_user()['id'];
$total = count_activities($uid);
$pages = max(1, (int)ceil($total / ACTIVITY_PER_PAGE));
$page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
$rows  = get_activities($uid, ACTIVITY_PER_PAGE, ($page - 1) * ACTIVITY_PER_PAGE);

render_account_start('Riwayat Aktivitas', 'activity');
?>
<div class="panel">
  <div class="panel-head"><h2>Riwayat Aktivitas</h2><span class="text-muted small"><?= number_format($total, 0, ',', '.') ?> catatan</span></div>
  <?php if ($rows): ?>
    <ul class="timeline">
      <?php foreach ($rows as $a): [$label, $icon, $color] = activity_meta($a['action']); ?>
        <li>
          <span class="tl-ico tl-<?= e($color) ?>"><i class="bi <?= e($icon) ?>"></i></span>
          <div class="tl-body">
            <div class="d-flex justify-content-between flex-wrap gap-1">
              <strong><?= e($label) ?></strong>
              <span class="text-muted small" title="<?= e($a['created_at']) ?>"><?= e(format_datetime_id($a['created_at'])) ?></span>
            </div>
            <?php if (!empty($a['description'])): ?><div class="text-muted small"><?= e($a['description']) ?></div><?php endif; ?>
            <div class="tl-meta"><i class="bi bi-hdd-network me-1"></i><?= e($a['ip_address'] ?? '-') ?></div>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php render_pagination($page, $pages, [], 'account/profile-activity.php'); ?>
  <?php else: ?>
    <div class="empty-state border-0 py-4"><div class="empty-icon"><i class="bi bi-clock-history"></i></div><p class="text-muted mb-0">Belum ada aktivitas.</p></div>
  <?php endif; ?>
</div>
<p class="small text-muted mt-3"><i class="bi bi-info-circle me-1"></i>Tidak mengenali sebuah aktivitas? Segera <a href="<?= e(url('account/profile-security.php')) ?>">ubah password</a> Anda.</p>
<?php render_account_end();
