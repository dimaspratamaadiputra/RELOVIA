<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/notifications.php';

require_login();
$uid = (int)current_user_id();

if (isset($_GET['open'])) {
    $n = notif_get($uid, (int)$_GET['open']);
    if ($n) {
        notif_mark_read($uid, (int)$n['id']);
        $link = $n['link'] === 'matches.php' ? 'account/matches.php' : $n['link'];
        redirect(url($link ?: 'account/notifications.php'));
    }
    redirect(url('account/notifications.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $n = notif_mark_all_read($uid);
    flash('success', $n ? "$n notifikasi ditandai dibaca." : 'Tidak ada notifikasi baru.');
    redirect(url('account/notifications.php'));
}

notif_prune();
$filterUnread = ($_GET['filter'] ?? '') === 'unread';
$type  = in_array($_GET['type'] ?? '', NOTIF_TYPES, true) ? (string)$_GET['type'] : '';
$f     = ['user_id' => $uid, 'unread' => $filterUnread, 'type' => $type];
$total = notif_count($f);
$pages = max(1, (int)ceil($total / NOTIF_PER_PAGE));
$page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
$items = array_map('notif_format', notif_fetch($f, NOTIF_PER_PAGE, ($page - 1) * NOTIF_PER_PAGE));
$unread = notif_unread_count($uid);
$keep  = array_filter(['filter' => $filterUnread ? 'unread' : '', 'type' => $type], fn($v) => $v !== '');

render_account_start('Notifikasi', 'notifications');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <div class="seg" role="group" aria-label="Filter">
    <a class="<?= !$filterUnread ? 'active' : '' ?>" href="<?= e(url('account/notifications.php' . ($type ? '?type=' . $type : ''))) ?>">Semua</a>
    <a class="<?= $filterUnread ? 'active' : '' ?>" href="<?= e(url('account/notifications.php?filter=unread' . ($type ? '&type=' . $type : ''))) ?>">Belum dibaca <span class="count-pill" data-unread-count><?= $unread ?></span></a>
  </div>
  <div class="d-flex gap-2 align-items-center flex-wrap">
    <form method="get" action="<?= e(url('account/notifications.php')) ?>" class="d-flex gap-2">
      <?php if ($filterUnread): ?><input type="hidden" name="filter" value="unread"><?php endif; ?>
      <select class="form-select form-select-sm" name="type" aria-label="Jenis notifikasi" data-autosubmit>
        <option value="">Semua jenis</option>
        <?php foreach (NOTIF_TYPES as $t): ?><option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e(notif_type_meta($t)[0]) ?></option><?php endforeach; ?>
      </select>
    </form>
    <form method="post" action="<?= e(url('account/notifications.php')) ?>" data-notif-readall-form>
      <?= csrf_field() ?>
      <button class="btn btn-outline-navy btn-sm" type="submit" data-notif-readall-page <?= $unread ? '' : 'disabled' ?>><i class="bi bi-check2-all me-1"></i>Tandai semua dibaca</button>
    </form>
  </div>
</div>

<div class="panel p-0 overflow-hidden" data-notif-page>
  <?php if ($items): ?>
    <ul class="notif-list">
      <?php foreach ($items as $n): ?>
        <li class="notif-row<?= $n['is_read'] ? '' : ' unread' ?>" data-notif-id="<?= (int)$n['id'] ?>">
          <span class="tl-ico tl-<?= e($n['color']) ?>"><i class="bi <?= e($n['icon']) ?>"></i></span>
          <a class="notif-body" href="<?= e($n['url']) ?>">
            <span class="notif-title"><?= e($n['title']) ?><?= $n['is_read'] ? '' : ' <span class="dot-new" title="Belum dibaca"></span>' ?></span>
            <span class="notif-msg"><?= e($n['message']) ?></span>
            <span class="notif-meta"><span class="badge-soft lost"><?= e($n['type_label']) ?></span> <?= e($n['time_ago']) ?></span>
          </a>
          <button class="btn btn-sm btn-light notif-mark" type="button" data-notif-read title="Tandai dibaca" aria-label="Tandai dibaca" <?= $n['is_read'] ? 'hidden' : '' ?>><i class="bi bi-check2"></i></button>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <div class="empty-state border-0 py-5">
      <div class="empty-icon"><i class="bi bi-bell-slash"></i></div>
      <p class="text-muted mb-0"><?= $filterUnread ? 'Tidak ada notifikasi yang belum dibaca.' : 'Belum ada notifikasi.' ?></p>
    </div>
  <?php endif; ?>
</div>
<?php render_pagination($page, $pages, $keep, 'account/notifications.php'); ?>
<p class="small text-muted mt-3"><i class="bi bi-info-circle me-1"></i>Notifikasi diperbarui otomatis tanpa memuat ulang halaman. Yang sudah dibaca disimpan <?= (int)NOTIF_RETENTION_DAYS ?> hari.</p>
<?php render_account_end();
