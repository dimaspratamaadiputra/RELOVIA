<?php
declare(strict_types=1);
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/matching.php';

function brand_favicon_uri(): string
{
    return 'data:image/svg+xml,' . rawurlencode(
        "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'>"
      . "<defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'>"
      . "<stop offset='0%' stop-color='#2563eb'/><stop offset='100%' stop-color='#06b6d4'/>"
      . "</linearGradient></defs>"
      . "<rect width='64' height='64' rx='18' fill='url(#g)'/>"
      . "<circle cx='32' cy='32' r='19' fill='none' stroke='rgba(255,255,255,0.85)' stroke-width='4'/>"
      . "<path d='M22 23h20M32 23v20' stroke='#fff' stroke-width='5.5' stroke-linecap='round'/>"
      . "<circle cx='46' cy='18' r='4.5' fill='#67e8f9'/>"
      . "</svg>"
    );
}

function brand_logo_html(string $href = 'index.php', string $extraClass = ''): string
{
    $mark = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">'
          . '<circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.1" opacity=".9"/>'
          . '<path d="M8.2 8.7h7.6M12 8.7v7.3" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"/>'
          . '<circle cx="17.5" cy="6.5" r="2" fill="#67e8f9"/>'
          . '</svg>';
    $name = APP_NAME === 'Temuvaro'
        ? 'Temu<span>varo</span>'
        : e(APP_NAME);
    return '<a class="' . e(trim('brand ' . $extraClass)) . '" href="' . e(url($href)) . '">'
         . '<span class="brand-mark">' . $mark . '</span>'
         . '<span class="brand-text">' . $name . '</span>'
         . '</a>';
}

function render_header(string $title, array $opts = []): void
{
    $user     = auth_user();
    $unread   = $user ? notif_unread_count((int)$user['id']) : 0;
    $active   = $opts['active'] ?? '';
    $desc     = $opts['description'] ?? (APP_NAME . ' — ' . APP_TAGLINE . '. Laporkan, lacak, dan temukan kembali barang hilang di ' . APP_CAMPUS_NAME . ' dengan pencocokan cerdas.');
    $overHero = !empty($opts['over_hero']);
    $robots   = $opts['robots'] ?? (!empty($opts['noindex']) ? 'noindex, nofollow' : 'index, follow');
    $scheme   = is_https() ? 'https' : 'http';
    $host     = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
    $reqPath  = strtok((string)($_SERVER['REQUEST_URI'] ?? '/'), '?') ?: '/';
    $canonUrl = $host !== '' ? ($scheme . '://' . $host . $reqPath) : '';
    $links = [
        'home'   => ['Beranda',      'index.php'],
        'browse' => ['Jelajahi',     'browse.php'],
        'lost'   => ['Lapor Hilang', 'pages/report-lost.php'],
        'found'  => ['Lapor Temuan', 'pages/report-found.php'],
        'track'  => ['Lacak Barang', 'pages/track.php'],
    ];
    $favicon = brand_favicon_uri();
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
  <meta name="description" content="<?= e($desc) ?>">
  <meta name="robots" content="<?= e($robots) ?>">
  <meta name="theme-color" content="#0a1a3f">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= e(APP_NAME) ?>">
  <meta property="og:locale" content="id_ID">
  <meta property="og:title" content="<?= e($title) ?> | <?= e(APP_NAME) ?>">
  <meta property="og:description" content="<?= e($desc) ?>">
  <meta name="twitter:card" content="summary">
<?php if ($canonUrl !== ''): ?>  <link rel="canonical" href="<?= e($canonUrl) ?>">
  <meta property="og:url" content="<?= e($canonUrl) ?>">
<?php endif; ?>
<?php if ($user): ?>  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<?php endif; ?>  <link rel="icon" href="<?= e($favicon) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="<?= $overHero ? 'nav-over-hero' : '' ?>" data-base="<?= e(BASE_URL) ?>"<?= $user ? ' data-notif-poll="' . (int)NOTIF_POLL_SECONDS . '"' : '' ?>>
<a class="visually-hidden-focusable skip-link" href="#main">Lewati ke konten</a>

<nav class="navbar navbar-expand-lg fixed-top site-nav">
  <div class="container">
    <?= brand_logo_html('index.php', 'navbar-brand') ?>
    <?php if ($user): ?><div class="d-lg-none ms-auto me-2"><?php render_notif_bell($unread, 'mobile'); ?></div><?php endif; ?>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
            aria-controls="mainNav" aria-expanded="false" aria-label="Buka menu">
      <i class="bi bi-list"></i>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav mx-lg-auto mb-2 mb-lg-0 gap-lg-1">
        <?php foreach ($links as $key => [$label, $href]): ?>
          <li class="nav-item">
            <a class="nav-link<?= $active === $key ? ' active' : '' ?>" href="<?= e(url($href)) ?>"><?= e($label) ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="d-flex align-items-lg-center flex-column flex-lg-row gap-2 nav-actions">
        <?php if ($user): ?>
          <div class="d-none d-lg-block"><?php render_notif_bell($unread, 'desktop'); ?></div>
          <div class="dropdown">
            <button class="btn btn-nav-ghost dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
              <?= avatar_html($user, 30) ?><span><?= e(first_name($user['name'])) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 nav-menu">
              <li class="px-3 pt-2 pb-1"><div class="fw-bold"><?= e($user['name']) ?></div><div class="small text-muted"><?= e($user['email']) ?></div></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= e(url('account/profile.php')) ?>"><i class="bi bi-person me-2"></i>Profil Saya</a></li>
              <li><a class="dropdown-item" href="<?= e(url('account/my-reports.php')) ?>"><i class="bi bi-collection me-2"></i>Laporan Saya</a></li>
              <li><a class="dropdown-item" href="<?= e(url('account/matches.php')) ?>"><i class="bi bi-stars me-2"></i>Rekomendasi Kecocokan</a></li>
              <li><a class="dropdown-item" href="<?= e(url('account/notifications.php')) ?>"><i class="bi bi-bell me-2"></i>Notifikasi</a></li>
              <li><a class="dropdown-item" href="<?= e(url('account/profile-edit.php')) ?>"><i class="bi bi-pencil-square me-2"></i>Edit Profil</a></li>
              <li><a class="dropdown-item" href="<?= e(url('account/profile-activity.php')) ?>"><i class="bi bi-clock-history me-2"></i>Riwayat Aktivitas</a></li>
              <?php if ($user['role'] === 'admin'): ?>
                <li><a class="dropdown-item" href="<?= e(url('admin/index.php')) ?>"><i class="bi bi-speedometer2 me-2"></i>Admin Panel</a></li>
              <?php endif; ?>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form method="post" action="<?= e(url('auth/logout.php')) ?>">
                  <?= csrf_field() ?>
                  <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                </form>
              </li>
            </ul>
          </div>
        <?php else: ?>
          <a class="btn btn-nav-ghost" href="<?= e(url('auth/login.php')) ?>">Masuk</a>
          <a class="btn btn-glow" href="<?= e(url('auth/register.php')) ?>">Daftar Gratis</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
<main id="main">
<?php render_flashes();
}

function render_footer(): void
{
    $year = date('Y');
    ?>
</main>

<footer class="site-footer">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-4">
        <?= brand_logo_html('index.php', 'brand-light mb-3 d-inline-flex') ?>
        <p class="footer-about"><?= e(APP_NAME) ?> adalah platform pelaporan barang hilang &amp; temuan untuk <?= e(APP_CAMPUS_NAME) ?>.
          Pencocokan cerdas berbasis kemiripan ciri membantu barang kembali ke pemiliknya lebih cepat dan aman.</p>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <h6 class="footer-title">Navigasi</h6>
        <ul class="footer-links">
          <li><a href="<?= e(url('index.php')) ?>">Beranda</a></li>
          <li><a href="<?= e(url('browse.php')) ?>">Jelajahi Barang</a></li>
          <li><a href="<?= e(url('pages/track.php')) ?>">Lacak Barang</a></li>
        </ul>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <h6 class="footer-title">Laporkan</h6>
        <ul class="footer-links">
          <li><a href="<?= e(url('pages/report-lost.php')) ?>">Barang Hilang</a></li>
          <li><a href="<?= e(url('pages/report-found.php')) ?>">Barang Ditemukan</a></li>
          <li><a href="<?= e(url('auth/register.php')) ?>">Buat Akun</a></li>
        </ul>
      </div>
      <div class="col-md-4 col-lg-4">
        <h6 class="footer-title">Hubungi Kami</h6>
        <ul class="footer-contact">
          <li><i class="bi bi-geo-alt"></i><span><?= e(APP_CONTACT_ADDR) ?></span></li>
          <li><i class="bi bi-envelope"></i><a href="mailto:<?= e(APP_CONTACT_EMAIL) ?>"><?= e(APP_CONTACT_EMAIL) ?></a></li>
          <li><i class="bi bi-telephone"></i><span><?= e(APP_CONTACT_PHONE) ?></span></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?= e($year) ?> <?= e(APP_NAME) ?> &middot; <?= e(APP_CAMPUS_NAME) ?>. Hak cipta dilindungi.</span>
      <span class="d-none d-md-inline">Dibangun untuk kepedulian dan keamanan bersama.</span>
    </div>
  </div>
</footer>

<button type="button" class="to-top" id="toTop" aria-label="Kembali ke atas"><i class="bi bi-arrow-up"></i></button>

<script src="<?= e(asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
<?php
}

function render_item_card(array $r): void
{
    $img  = item_image_url($r);
    [$sLabel, $sClass] = status_info($r['type'], $r['status']);
    $href = url('item.php?type=' . $r['type'] . '&id=' . (int)$r['id']);
    ?>
<div class="col-sm-6 col-lg-4 col-xl-3 item-col reveal" data-type="<?= e($r['type']) ?>" data-cat="<?= e($r['category_slug']) ?>">
  <a class="item-card" href="<?= e($href) ?>">
    <div class="item-media grad-<?= gradient_index($r['category_slug']) ?>">
      <?php if ($img): ?>
        <img src="<?= e($img) ?>" alt="<?= e($r['title']) ?>" loading="lazy">
      <?php else: ?>
        <span class="item-emoji" aria-hidden="true"><?= e($r['category_icon'] ?: '📦') ?></span>
      <?php endif; ?>
      <span class="type-badge type-<?= e($r['type']) ?>"><?= e(type_label($r['type'])) ?></span>
      <span class="status-pill status-<?= e($sClass) ?>"><?= e($sLabel) ?></span>
    </div>
    <div class="item-body">
      <div class="item-cat"><?= e($r['category_name']) ?></div>
      <h3 class="item-title"><?= e($r['title']) ?></h3>
      <p class="item-desc"><?= e(excerpt($r['description'], 85)) ?></p>
      <div class="item-meta">
        <span><i class="bi bi-geo-alt"></i><?= e(excerpt($r['location'], 28)) ?></span>
        <span><i class="bi bi-clock"></i><?= e(time_ago($r['created_at'])) ?></span>
      </div>
    </div>
  </a>
</div>
<?php
}

function render_pagination(int $page, int $pages, array $query, string $base = 'browse.php'): void
{
    if ($pages <= 1) return;
    $link = fn(int $p) => e(url($base) . '?' . http_build_query(array_merge($query, ['page' => $p])));
    $from = max(1, $page - 2);
    $to   = min($pages, $page + 2);
    ?>
<nav aria-label="Navigasi halaman" class="mt-5">
  <ul class="pagination pagination-modern justify-content-center flex-wrap">
    <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="<?= $link(max(1, $page - 1)) ?>" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></a></li>
    <?php if ($from > 1): ?>
      <li class="page-item"><a class="page-link" href="<?= $link(1) ?>">1</a></li>
      <?php if ($from > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
    <?php endif; ?>
    <?php for ($i = $from; $i <= $to; $i++): ?>
      <li class="page-item<?= $i === $page ? ' active' : '' ?>"><a class="page-link" href="<?= $link($i) ?>"><?= $i ?></a></li>
    <?php endfor; ?>
    <?php if ($to < $pages): ?>
      <?php if ($to < $pages - 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
      <li class="page-item"><a class="page-link" href="<?= $link($pages) ?>"><?= $pages ?></a></li>
    <?php endif; ?>
    <li class="page-item<?= $page >= $pages ? ' disabled' : '' ?>"><a class="page-link" href="<?= $link(min($pages, $page + 1)) ?>" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></a></li>
  </ul>
</nav>
<?php
}

function render_coming_soon(string $title, string $icon, string $text, string $active = ''): void
{
    render_header($title, ['active' => $active]);
    ?>
<section class="page-hero">
  <div class="container text-center">
    <h1><?= e($title) ?></h1>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="empty-state mx-auto" style="max-width:560px">
      <div class="empty-icon"><i class="bi <?= e($icon) ?>"></i></div>
      <h2 class="h4 fw-bold">Segera hadir</h2>
      <p class="text-muted mb-4"><?= e($text) ?></p>
      <a class="btn btn-glow" href="<?= e(url('browse.php')) ?>"><i class="bi bi-grid me-2"></i>Jelajahi Barang</a>
    </div>
  </div>
</section>
<?php
    render_footer();
}

function render_flashes(): void
{
    $items = flash_take();
    if (!$items) return;
    $icons = ['success' => 'bi-check-circle-fill', 'danger' => 'bi-exclamation-triangle-fill',
              'warning' => 'bi-exclamation-circle-fill', 'info' => 'bi-info-circle-fill'];
    echo '<div class="flash-stack" role="status" aria-live="polite">';
    foreach ($items as $f) {
        $t = isset($icons[$f['type']]) ? $f['type'] : 'info';
        echo '<div class="alert alert-' . e($t) . ' alert-dismissible fade show shadow" role="alert">'
           . '<i class="bi ' . $icons[$t] . ' me-2"></i>' . e($f['message'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
    }
    echo '</div>';
}

function render_error_page(int $code, string $message): void
{
    $titles = [403 => 'Akses ditolak', 404 => 'Halaman tidak ditemukan', 419 => 'Sesi kedaluwarsa'];
    $title  = $titles[$code] ?? 'Terjadi kesalahan';
    render_header($title, ['noindex' => true]);
    ?>
<section class="section">
  <div class="container">
    <div class="empty-state mx-auto" style="max-width:560px">
      <div class="empty-icon"><i class="bi <?= $code === 403 ? 'bi-shield-lock' : 'bi-exclamation-octagon' ?>"></i></div>
      <div class="text-muted small fw-bold mb-1">KODE <?= (int)$code ?></div>
      <h1 class="h4 fw-bold"><?= e($title) ?></h1>
      <p class="text-muted mb-4"><?= e($message) ?></p>
      <a class="btn btn-glow" href="<?= e(url('index.php')) ?>"><i class="bi bi-house me-2"></i>Kembali ke Beranda</a>
    </div>
  </div>
</section>
<?php
    render_footer();
}

function render_auth_start(string $title, string $heading, string $sub): void
{
    render_header($title, ['noindex' => true]);
    ?>
<section class="auth-section">
  <div class="container">
    <div class="auth-wrap">
      <aside class="auth-side">
        <span class="eyebrow"><span class="pulse-dot"></span> <?= e(APP_NAME) ?> &middot; <?= e(APP_CAMPUS_NAME) ?></span>
        <h2>Barang tertinggal? <span class="text-gradient">Temukan kembali.</span></h2>
        <p>Satu akun <?= e(APP_NAME) ?> untuk melapor, memantau progres, dan menerima rekomendasi kecocokan secara real-time.</p>
        <ul class="auth-points">
          <li><i class="bi bi-lightning-charge"></i>Pencocokan cerdas laporan hilang &amp; temuan</li>
          <li><i class="bi bi-bell"></i>Notifikasi instan saat ada kandidat yang mirip</li>
          <li><i class="bi bi-shield-check"></i>Privasi kontak terjaga &amp; terverifikasi admin</li>
        </ul>
      </aside>
      <div class="auth-card">
        <h1 class="auth-title"><?= e($heading) ?></h1>
        <p class="auth-sub"><?= e($sub) ?></p>
<?php
}

function render_auth_end(): void
{
    ?>
      </div>
    </div>
  </div>
</section>
<?php
    render_footer();
}

function render_account_start(string $title, string $active): void
{
    $u = auth_user();
    $items = [
        'overview' => ['Ringkasan',         'bi-grid',          'account/profile.php'],
        'reports'  => ['Laporan Saya',      'bi-collection',    'account/my-reports.php'],
        'matches'  => ['Rekomendasi',       'bi-stars',         'account/matches.php'],
        'notifications' => ['Notifikasi',   'bi-bell',          'account/notifications.php'],
        'edit'     => ['Edit Profil',       'bi-pencil-square', 'account/profile-edit.php'],
        'security' => ['Keamanan',          'bi-shield-lock',   'account/profile-security.php'],
        'activity' => ['Riwayat Aktivitas', 'bi-clock-history', 'account/profile-activity.php'],
    ];
    $badges = ['notifications' => notif_unread_count((int)$u['id']), 'matches' => match_pending_count_for_user((int)$u['id'])];
    render_header($title, ['noindex' => true]);
    ?>
<section class="page-hero account-hero">
  <div class="container d-flex align-items-center gap-3 gap-md-4 flex-wrap">
    <?= avatar_html($u, 84, 'avatar-ring') ?>
    <div>
      <h1 class="mb-1"><?= e($u['name']) ?></h1>
      <p class="d-flex flex-wrap gap-2 align-items-center">
        <span><?= e($u['email']) ?></span>
        <span class="role-badge role-<?= e($u['role']) ?>"><?= e(role_label($u['role'])) ?></span>
      </p>
    </div>
  </div>
</section>
<section class="section pt-4 pb-5">
  <div class="container">
    <div class="row g-4">
      <aside class="col-lg-3">
        <nav class="account-nav" aria-label="Menu akun">
          <?php foreach ($items as $key => [$label, $icon, $href]): ?>
            <a class="<?= $active === $key ? 'active' : '' ?>" href="<?= e(url($href)) ?>"><i class="bi <?= e($icon) ?>"></i><span><?= e($label) ?></span><?php if (!empty($badges[$key])): ?><span class="nav-badge"<?= $key === 'notifications' ? ' data-unread-count' : '' ?>><?= (int)$badges[$key] ?></span><?php endif; ?></a>
          <?php endforeach; ?>
          <?php if ($u['role'] === 'admin'): ?>
            <a href="<?= e(url('admin/index.php')) ?>"><i class="bi bi-speedometer2"></i><span>Admin Panel</span></a>
          <?php endif; ?>
        </nav>
      </aside>
      <div class="col-lg-9">
<?php
}

function render_account_end(): void
{
    ?>
      </div>
    </div>
  </div>
</section>
<?php
    render_footer();
}

function render_notif_bell(int $unread, string $variant): void
{
    ?>
<div class="dropdown notif-wrap" data-notif data-unread="<?= (int)$unread ?>">
  <button class="btn notif-bell" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifikasi">
    <i class="bi bi-bell"></i>
    <span class="notif-badge" data-notif-badge <?= $unread > 0 ? '' : 'hidden' ?>><?= $unread > 99 ? '99+' : (int)$unread ?></span>
  </button>
  <div class="dropdown-menu dropdown-menu-end notif-panel shadow border-0">
    <div class="notif-panel-head">
      <strong>Notifikasi</strong>
      <button class="btn btn-sm btn-link text-decoration-none p-0" type="button" data-notif-readall>Tandai semua dibaca</button>
    </div>
    <div class="notif-panel-list" data-notif-list aria-live="polite"><div class="notif-empty">Memuat…</div></div>
    <a class="notif-panel-foot" href="<?= e(url('account/notifications.php')) ?>">Lihat semua riwayat <i class="bi bi-arrow-right"></i></a>
  </div>
</div>
<?php
}
