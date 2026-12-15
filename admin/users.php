<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';

require_admin();
$me = (int)current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $res = admin_update_user((string)($_POST['action'] ?? ''), (int)($_POST['user_id'] ?? 0));
    flash($res['ok'] ? 'success' : 'danger', $res['message']);
    $back = 'admin/users.php';
    $qs = (string)($_POST['return_qs'] ?? '');
    if (preg_match('/^[A-Za-z0-9_=&%\-]*$/', $qs) && $qs !== '') $back .= '?' . $qs;
    redirect(url($back));
}

$f = [
    'q'      => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60),
    'role'   => in_array($_GET['role'] ?? '', ['admin', 'viewer'], true) ? $_GET['role'] : '',
    'status' => in_array($_GET['status'] ?? '', ['active', 'inactive'], true) ? $_GET['status'] : '',
];
$ustats = admin_user_stats();
$total  = admin_count_users($f);
$pages  = max(1, (int)ceil($total / USERS_PER_PAGE));
$page   = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
$rows   = admin_list_users($f, USERS_PER_PAGE, ($page - 1) * USERS_PER_PAGE);
$keep   = array_filter($f, fn($v) => $v !== '');
$retQs  = http_build_query(array_merge($keep, $page > 1 ? ['page' => $page] : []));

render_admin_start('Manajemen Pengguna', 'users', ['subtitle' => 'Kelola akun civitas kampus, peran, dan status aktif']);
?>

<div class="row g-3 mb-4">
  <?php foreach ([
      ['bi-people-fill',   $ustats['total'],    'Total Pengguna', 'blue'],
      ['bi-person-check',  $ustats['active'],   'Aktif',          'green'],
      ['bi-person-slash',  $ustats['inactive'], 'Nonaktif',       'amber'],
      ['bi-shield-check',  $ustats['admins'],   'Admin',          'cyan'],
      ['bi-person-plus',   $ustats['new_week'], 'Baru 7 Hari',    'navy'],
  ] as [$ic, $val, $lbl, $clr]): ?>
    <div class="col-6 col-md-4 col-xl">
      <div class="mini-stat">
        <span class="mini-stat-ico kpi-ico <?= e($clr) ?>"><i class="bi <?= e($ic) ?>"></i></span>
        <div>
          <div class="fw-bold fs-5 lh-1"><?= number_format((int)$val, 0, ',', '.') ?></div>
          <div class="xsmall text-muted"><?= e($lbl) ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<form class="admin-filter-card mb-4" method="get" action="<?= e(url('admin/users.php')) ?>">
  <div class="row g-2 align-items-center">
    <div class="col-lg-5">
      <input class="form-control" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Cari nama, email, atau NIM/NIP…" maxlength="60">
    </div>
    <div class="col-6 col-lg-3">
      <select class="form-select" name="role" aria-label="Peran">
        <option value="">Semua peran</option>
        <option value="viewer" <?= $f['role'] === 'viewer' ? 'selected' : '' ?>>Pengguna</option>
        <option value="admin"  <?= $f['role'] === 'admin'  ? 'selected' : '' ?>>Admin</option>
      </select>
    </div>
    <div class="col-6 col-lg-2">
      <select class="form-select" name="status" aria-label="Status">
        <option value="">Semua status</option>
        <option value="active"   <?= $f['status'] === 'active'   ? 'selected' : '' ?>>Aktif</option>
        <option value="inactive" <?= $f['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
      </select>
    </div>
    <div class="col-lg-2 d-flex gap-2">
      <button class="btn btn-glow flex-grow-1" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button>
      <?php if ($keep): ?>
        <a class="btn btn-outline-navy" href="<?= e(url('admin/users.php')) ?>" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
      <?php endif; ?>
    </div>
  </div>
</form>

<div class="panel p-0 overflow-hidden">
  <div class="table-responsive">
    <table class="table table-modern align-middle mb-0">
      <thead>
        <tr>
          <th>Pengguna</th>
          <th>Peran</th>
          <th>Status</th>
          <th>Laporan</th>
          <th>Masuk Terakhir</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r): $isMe = (int)$r['id'] === $me; $active = (int)$r['is_active'] === 1; ?>
        <tr>
          <td>
            <div class="d-flex align-items-center gap-3">
              <?= avatar_html($r, 40) ?>
              <div>
                <div class="fw-bold"><?= e($r['name']) ?><?= $isMe ? ' <span class="badge-soft lost ms-1">Anda</span>' : '' ?></div>
                <div class="small text-muted"><?= e($r['email']) ?><?= $r['campus_id'] ? ' &middot; ' . e($r['campus_id']) : '' ?></div>
              </div>
            </div>
          </td>
          <td><span class="role-badge role-<?= e($r['role']) ?>"><?= e(role_label($r['role'])) ?></span></td>
          <td><span class="badge-soft <?= $active ? 'status-success' : 'status-muted' ?>"><?= $active ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td class="small text-nowrap">
            <span class="badge-soft lost"><?= (int)$r['lost_count'] ?> Hilang</span>
            <span class="badge-soft found"><?= (int)$r['found_count'] ?> Temuan</span>
          </td>
          <td class="small text-muted text-nowrap"><?= e(format_datetime_id($r['last_login_at'])) ?></td>
          <td class="text-end text-nowrap">
            <?php if ($isMe): ?>
              <span class="text-muted small">&mdash;</span>
            <?php else: ?>
              <?php
              $acts = [
                  [
                      $r['role'] === 'admin' ? 'make_user' : 'make_admin',
                      $r['role'] === 'admin' ? 'Jadikan Pengguna' : 'Jadikan Admin',
                      'bi-shield',
                      'btn-outline-navy',
                      $r['role'] === 'admin' ? 'Turunkan peran ' . $r['name'] . ' menjadi pengguna biasa?' : 'Jadikan ' . $r['name'] . ' sebagai admin?',
                      $r['role'] === 'admin' ? 'warning' : 'primary',
                  ],
                  [
                      $active ? 'deactivate' : 'activate',
                      $active ? 'Nonaktifkan' : 'Aktifkan',
                      $active ? 'bi-person-slash' : 'bi-person-check',
                      $active ? 'btn-outline-danger' : 'btn-outline-success',
                      ($active ? 'Nonaktifkan akun ' : 'Aktifkan kembali akun ') . $r['name'] . '?',
                      $active ? 'danger' : 'success',
                  ],
              ];
              foreach ($acts as [$act, $label, $icon, $cls, $confirm, $variant]): ?>
                <form method="post" action="<?= e(url('admin/users.php')) ?>" class="d-inline"
                      data-modal-confirm="<?= e($confirm) ?>"
                      data-modal-title="<?= e($label) ?>"
                      data-modal-btn="<?= e($label) ?>"
                      data-modal-variant="<?= e($variant) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="<?= e($act) ?>">
                  <input type="hidden" name="user_id" value="<?= (int)$r['id'] ?>">
                  <input type="hidden" name="return_qs" value="<?= e($retQs) ?>">
                  <button class="btn btn-sm <?= e($cls) ?>" type="submit" title="<?= e($label) ?>">
                    <i class="bi <?= e($icon) ?>"></i><span class="d-none d-xl-inline ms-1"><?= e($label) ?></span>
                  </button>
                </form>
              <?php endforeach; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="6" class="text-center text-muted py-5">Tidak ada pengguna yang cocok.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="small text-muted mt-3"><?= number_format($total, 0, ',', '.') ?> pengguna ditemukan.</div>
<?php render_pagination($page, $pages, $keep, 'admin/users.php'); ?>
<?php render_admin_end();
