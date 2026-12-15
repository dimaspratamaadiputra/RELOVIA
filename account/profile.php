<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$u       = auth_user();
$counts  = get_user_counts((int)$u['id']);
$reports = get_user_reports((int)$u['id'], 20);

render_account_start('Profil Saya', 'overview');
?>
<div class="row g-3 mb-4">
  <?php foreach ([
      ['bi-search',      $counts['lost'],     'Laporan Hilang'],
      ['bi-box-seam',    $counts['found'],    'Laporan Temuan'],
      ['bi-patch-check', $counts['reunited'], 'Berhasil Dipertemukan'],
  ] as [$icon, $num, $label]): ?>
    <div class="col-sm-4">
      <div class="stat-card"><span class="stat-ico"><i class="bi <?= e($icon) ?>"></i></span>
        <div><div class="stat-num"><?= (int)$num ?></div><div class="stat-label"><?= e($label) ?></div></div></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="panel mb-4">
  <div class="panel-head"><h2>Informasi Akun</h2><a class="btn btn-outline-navy btn-sm" href="<?= e(url('account/profile-edit.php')) ?>"><i class="bi bi-pencil me-1"></i>Edit</a></div>
  <ul class="meta-list">
    <li><span class="mi"><i class="bi bi-person"></i></span><div><div class="ml">Nama</div><div class="mv"><?= e($u['name']) ?></div></div></li>
    <li><span class="mi"><i class="bi bi-envelope"></i></span><div><div class="ml">Email</div><div class="mv"><?= e($u['email']) ?></div></div></li>
    <li><span class="mi"><i class="bi bi-person-vcard"></i></span><div><div class="ml">NIM / NIP</div><div class="mv"><?= e($u['campus_id'] ?: '-') ?></div></div></li>
    <li><span class="mi"><i class="bi bi-telephone"></i></span><div><div class="ml">Telepon</div><div class="mv"><?= e($u['phone'] ?: '-') ?></div></div></li>
    <li><span class="mi"><i class="bi bi-shield-check"></i></span><div><div class="ml">Peran</div><div class="mv"><?= e(role_label($u['role'])) ?></div></div></li>
    <li><span class="mi"><i class="bi bi-calendar-check"></i></span><div><div class="ml">Bergabung</div><div class="mv"><?= e(format_date_id($u['created_at'])) ?></div></div></li>
    <li><span class="mi"><i class="bi bi-clock"></i></span><div><div class="ml">Masuk terakhir</div><div class="mv"><?= e(format_datetime_id($u['last_login_at'])) ?></div></div></li>
  </ul>
</div>

<div class="panel">
  <div class="panel-head"><h2>Laporan Saya</h2><a class="btn btn-outline-navy btn-sm" href="<?= e(url('account/my-reports.php')) ?>"><i class="bi bi-gear me-1"></i>Kelola</a></div>
  <?php if ($reports): ?>
    <div class="table-responsive">
      <table class="table table-modern align-middle mb-0">
        <thead><tr><th>Barang</th><th>Jenis</th><th>Status</th><th>Dibuat</th></tr></thead>
        <tbody>
        <?php foreach ($reports as $r): [$sl, $sc] = status_info($r['type'], $r['status']); ?>
          <tr>
            <td><a class="fw-bold text-decoration-none" href="<?= e(url('item.php?type=' . $r['type'] . '&id=' . (int)$r['id'])) ?>"><?= e(excerpt($r['title'], 48)) ?></a></td>
            <td><span class="badge-soft <?= e($r['type']) ?>"><?= e(type_label($r['type'])) ?></span></td>
            <td><span class="badge-soft status-<?= e($sc) ?>"><?= e($sl) ?></span></td>
            <td class="text-muted small"><?= e(time_ago($r['created_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty-state border-0 py-4">
      <div class="empty-icon"><i class="bi bi-inbox"></i></div>
      <p class="text-muted mb-3">Anda belum membuat laporan.</p>
      <a class="btn btn-glow" href="<?= e(url('pages/report-lost.php')) ?>">Buat Laporan</a>
    </div>
  <?php endif; ?>
</div>
<?php render_account_end();
