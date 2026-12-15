<?php
declare(strict_types=1);
require_once __DIR__ . '/admin.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/matching.php';

function admin_sidebar_nav(string $active, array $badges, array $user, bool $mobile = false): void
{
    $menuGroups = [
        'Utama' => [
            'dashboard' => ['Dashboard', 'bi-grid-1x2-fill', 'admin/index.php', null],
        ],
        'Manajemen' => [
            'reports'    => ['Semua Laporan', 'bi-collection-fill', 'admin/reports.php', null],
            'verify'     => ['Verifikasi Laporan', 'bi-patch-check-fill', 'admin/reports.php?verified=0', $badges['unverified'] > 0 ? $badges['unverified'] : null],
            'categories' => ['Kategori Barang', 'bi-tags-fill', 'admin/categories.php', null],
            'matches'    => ['Smart Matching', 'bi-stars', 'admin/matches.php', $badges['matches'] > 0 ? $badges['matches'] : null],
            'users'      => ['Pengguna', 'bi-people-fill', 'admin/users.php', null],
        ],
        'Audit & Sistem' => [
            'logs' => ['Riwayat Aktivitas', 'bi-clock-history', 'admin/logs.php', null],
        ],
    ];
    ?>
  <div class="admin-brand">
    <a class="brand brand-light" href="<?= e(url('admin/index.php')) ?>">
      <span class="brand-mark"><i class="bi bi-search"></i></span>
      <span class="brand-text">Find<span>It</span></span>
    </a>
    <span class="admin-chip">ADMIN</span>
  </div>

  <div class="admin-nav-scroll">
    <?php foreach ($menuGroups as $group => $items): ?>
      <div class="admin-nav-group">
        <div class="admin-nav-label"><?= e($group) ?></div>
        <nav class="admin-nav-list" aria-label="<?= e($group) ?>">
          <?php foreach ($items as $key => [$label, $icon, $href, $badge]): ?>
            <a class="admin-nav-link<?= $active === $key ? ' active' : '' ?>" href="<?= e(url($href)) ?>">
              <i class="bi <?= e($icon) ?>"></i>
              <span><?= e($label) ?></span>
              <?php if ($badge !== null): ?>
                <span class="admin-nav-badge"><?= (int)$badge ?></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>
    <?php endforeach; ?>

    <div class="admin-nav-group">
      <div class="admin-nav-label">Pintasan</div>
      <nav class="admin-nav-list" aria-label="Pintasan">
        <a class="admin-nav-link" href="<?= e(url('index.php')) ?>"><i class="bi bi-globe2"></i><span>Lihat Situs Publik</span></a>
        <a class="admin-nav-link" href="<?= e(url('account/profile.php')) ?>"><i class="bi bi-person-circle"></i><span>Profil Saya</span></a>
      </nav>
    </div>
  </div>

  <div class="admin-sidebar-foot">
    <div class="d-flex align-items-center gap-2 min-w-0">
      <?= avatar_html($user, 38) ?>
      <div class="min-w-0">
        <div class="text-white fw-bold small text-truncate"><?= e($user['name']) ?></div>
        <div class="text-white-50 xsmall text-truncate"><?= e($user['email']) ?></div>
      </div>
    </div>
    <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="ms-auto">
      <?= csrf_field() ?>
      <button class="btn btn-sm btn-admin-logout" type="submit" title="Keluar" aria-label="Keluar">
        <i class="bi bi-box-arrow-right"></i>
      </button>
    </form>
  </div>
<?php
}

function render_admin_start(string $title, string $active, array $opts = []): void
{
    require_admin();
    $user    = auth_user();
    $unread  = notif_unread_count((int)$user['id']);
    $ms      = admin_match_stats();
    $hasVer  = schema_has_report_verification();
    $unver   = 0;
    if ($hasVer) {
        $unver = (int)db()->query("SELECT (SELECT COUNT(*) FROM lost_reports WHERE is_verified = 0 AND status <> 'closed') + (SELECT COUNT(*) FROM found_reports WHERE is_verified = 0 AND status <> 'closed')")->fetchColumn();
    }
    $badges  = ['unverified' => $unver, 'matches' => $ms['pending']];
    $sub     = $opts['subtitle'] ?? 'Panel kendali administrasi FindIt';
    $qQuick  = trim((string)($_GET['q'] ?? ''));

    $favicon = "data:image/svg+xml," . rawurlencode(
        "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'><rect width='64' height='64' rx='16' fill='#2563eb'/>"
      . "<circle cx='29' cy='29' r='12' fill='none' stroke='#22d3ee' stroke-width='6'/>"
      . "<path d='M38 38l12 12' stroke='#fff' stroke-width='6' stroke-linecap='round'/></svg>"
    );
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | Admin <?= e(APP_NAME) ?></title>
  <meta name="theme-color" content="#0a1a3f">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <link rel="icon" href="<?= e($favicon) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin-body" data-base="<?= e(BASE_URL) ?>" data-notif-poll="<?= (int)NOTIF_POLL_SECONDS ?>">
<a class="visually-hidden-focusable skip-link" href="#main">Lewati ke konten</a>

<div class="admin-shell">

  <aside class="admin-sidebar d-none d-lg-flex" aria-label="Sidebar Admin">
    <?php admin_sidebar_nav($active, $badges, $user, false); ?>
  </aside>

  <div class="offcanvas offcanvas-start admin-offcanvas text-white d-lg-none" tabindex="-1" id="adminSidebarOffcanvas" aria-labelledby="adminSidebarLabel">
    <div class="offcanvas-header border-bottom border-white border-opacity-10 py-2 px-3">
      <span class="visually-hidden" id="adminSidebarLabel">Menu Admin</span>
      <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body p-0 d-flex flex-column">
      <?php admin_sidebar_nav($active, $badges, $user, true); ?>
    </div>
  </div>

  <div class="admin-main">

    <header class="admin-topbar">
      <div class="d-flex align-items-center gap-3 min-w-0">
        <button class="btn btn-icon-soft d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebarOffcanvas" aria-label="Buka menu admin">
          <i class="bi bi-list fs-4"></i>
        </button>
        <div class="min-w-0">
          <h1 class="admin-top-title text-truncate mb-0"><?= e($title) ?></h1>
          <div class="admin-top-sub text-truncate d-none d-sm-block"><?= e($sub) ?></div>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2 gap-md-3 ms-auto">
        <form class="admin-top-search d-none d-md-flex" method="get" action="<?= e(url('admin/reports.php')) ?>" role="search">
          <i class="bi bi-search"></i>
          <input type="search" name="q" value="<?= e($active === 'reports' || $active === 'verify' ? $qQuick : '') ?>" placeholder="Cari laporan / kode lacak…" maxlength="60" aria-label="Cari laporan">
        </form>

        <a class="btn btn-sm btn-outline-navy d-none d-xl-inline-flex align-items-center gap-1" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">
          <i class="bi bi-box-arrow-up-right"></i><span>Situs</span>
        </a>

        <?php render_notif_bell($unread, 'admin'); ?>

        <div class="dropdown">
          <button class="btn btn-admin-profile dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <?= avatar_html($user, 34) ?>
            <span class="d-none d-sm-inline fw-bold small"><?= e(first_name($user['name'])) ?></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow border-0 nav-menu">
            <li class="px-3 pt-2 pb-1">
              <div class="fw-bold"><?= e($user['name']) ?></div>
              <div class="small text-muted"><?= e($user['email']) ?></div>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= e(url('admin/index.php')) ?>"><i class="bi bi-grid-1x2 me-2"></i>Dashboard Admin</a></li>
            <li><a class="dropdown-item" href="<?= e(url('admin/logs.php')) ?>"><i class="bi bi-clock-history me-2"></i>Riwayat Aktivitas</a></li>
            <li><a class="dropdown-item" href="<?= e(url('account/profile.php')) ?>"><i class="bi bi-person me-2"></i>Profil Saya</a></li>
            <li><a class="dropdown-item" href="<?= e(url('index.php')) ?>"><i class="bi bi-globe2 me-2"></i>Situs Publik</a></li>
            <li><hr class="dropdown-divider"></li>
            <li>
              <form method="post" action="<?= e(url('auth/logout.php')) ?>">
                <?= csrf_field() ?>
                <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
              </form>
            </li>
          </ul>
        </div>
      </div>
    </header>

    <main class="admin-content" id="main">
      <?php render_flashes(); ?>
      <?php if (!$hasVer): ?>
        <div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex align-items-start gap-3 mb-4" role="alert">
          <i class="bi bi-exclamation-triangle-fill fs-4 text-warning"></i>
          <div>
            <strong>Skema database belum yang terbaru.</strong>
            <div class="small">Fitur verifikasi laporan memerlukan kolom baru pada database. Cadangkan data, lalu import ulang <code>database/campus_lost_found.sql</code> di phpMyAdmin atau MySQL CLI.</div>
          </div>
        </div>
      <?php endif; ?>
<?php
}

function render_admin_end(): void
{
    $year = date('Y');
    ?>
    </main>

    <footer class="admin-footer">
      <span>&copy; <?= e($year) ?> <?= e(APP_NAME) ?> Admin Console &middot; <?= e(APP_CAMPUS_NAME) ?></span>
      <span class="d-none d-sm-inline text-muted">Semua tindakan admin tercatat otomatis di log audit.</span>
    </footer>
  </div>
</div>

<div class="modal fade" id="adminConfirmModal" tabindex="-1" aria-labelledby="adminConfirmTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content admin-modal border-0 shadow-lg">
      <div class="modal-header border-0 pb-0">
        <div class="d-flex align-items-center gap-3">
          <span class="modal-ico-badge" id="adminConfirmIconWrap"><i class="bi bi-question-circle" id="adminConfirmIcon"></i></span>
          <h5 class="modal-title fw-bold mb-0" id="adminConfirmTitle">Konfirmasi Tindakan</h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body pt-3">
        <p class="text-muted mb-0" id="adminConfirmMessage">Apakah Anda yakin ingin melanjutkan?</p>
      </div>
      <div class="modal-footer border-0 pt-1">
        <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger fw-semibold" id="adminConfirmSubmit">Ya, Lanjutkan</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="adminFakeDeleteModal" tabindex="-1" aria-labelledby="adminFakeDeleteTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content admin-modal border-0 shadow-lg" method="post" action="<?= e(url('pages/report-action.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete_fake">
      <input type="hidden" name="type" id="fakeDelType" value="">
      <input type="hidden" name="id" id="fakeDelId" value="">
      <input type="hidden" name="return" id="fakeDelReturn" value="admin/reports.php">
      <div class="modal-header border-0 pb-0">
        <div class="d-flex align-items-center gap-3">
          <span class="modal-ico-badge modal-ico-danger"><i class="bi bi-shield-x"></i></span>
          <div>
            <h5 class="modal-title fw-bold mb-0" id="adminFakeDeleteTitle">Hapus Laporan Palsu / Spam</h5>
            <div class="small text-muted" id="fakeDelItemLabel">-</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body pt-3">
        <div class="alert alert-danger bg-danger bg-opacity-10 border-0 text-danger small mb-3">
          <i class="bi bi-exclamation-triangle me-1"></i>
          Laporan beserta fotonya akan dihapus permanen dan dicatat di riwayat aktivitas admin.
        </div>
        <div class="mb-3">
          <label class="form-label fw-bold small" for="fakeReasonPreset">Alasan Penghapusan</label>
          <select class="form-select" id="fakeReasonPreset" name="reason_preset">
            <option value="Laporan palsu / fiktif">Laporan palsu / fiktif</option>
            <option value="Spam atau konten tidak pantas">Spam atau konten tidak pantas</option>
            <option value="Duplikat laporan yang sama">Duplikat laporan yang sama</option>
            <option value="Informasi kontak atau barang tidak valid">Informasi kontak atau barang tidak valid</option>
          </select>
        </div>
        <div>
          <label class="form-label fw-bold small" for="fakeReasonNote">Catatan Tambahan <span class="text-muted fw-normal">(opsional)</span></label>
          <textarea class="form-control" id="fakeReasonNote" name="reason_note" rows="2" maxlength="120" placeholder="Keterangan tambahan untuk log audit &amp; notifikasi pemilik…"></textarea>
        </div>
      </div>
      <div class="modal-footer border-0 pt-1">
        <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-danger fw-semibold"><i class="bi bi-trash me-1"></i>Hapus Permanen</button>
      </div>
    </form>
  </div>
</div>

<script src="<?= e(asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<script src="<?= e(asset('js/admin.js')) ?>"></script>
</body>
</html>
<?php
}
