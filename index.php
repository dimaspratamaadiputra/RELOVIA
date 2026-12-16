<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

$stats      = get_stats();
$categories = get_categories();
$latest     = fetch_reports([], 12, 0);
$spotlight  = array_slice($latest, 0, 3);

render_header(APP_TAGLINE, ['active' => 'home', 'over_hero' => true]);
?>

<section class="hero">
  <span class="blob b1"></span><span class="blob b2"></span>
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-7">
        <span class="eyebrow hero-anim"><span class="pulse-dot"></span> Pencocokan cerdas aktif &middot; <?= e(APP_CAMPUS_NAME) ?></span>
        <h1 class="hero-anim d1">Barang hilang atau tertinggal?<br><span class="text-gradient">Temukan lagi lewat <?= e(APP_NAME) ?>.</span></h1>
        <p class="lead hero-anim d2">Laporkan barang hilang maupun temuan dalam hitungan menit. Sistem pencocokan cerdas <?= e(APP_NAME) ?> otomatis menghubungkan ciri barang agar lebih cepat kembali ke pemiliknya.</p>

        <form class="search-box js-live-search hero-anim d3" action="<?= e(url('browse.php')) ?>" method="get" role="search" autocomplete="off">
          <label class="field">
            <i class="bi bi-search"></i>
            <input type="search" name="q" placeholder="Cari: dompet hitam, kunci motor, laptop…" aria-label="Kata kunci pencarian" maxlength="60">
          </label>
          <select name="type" aria-label="Jenis laporan">
            <option value="">Semua</option>
            <option value="lost">Hilang</option>
            <option value="found">Ditemukan</option>
          </select>
          <button class="btn btn-glow" type="submit">Cari</button>
          <ul class="search-suggest" role="listbox"></ul>
        </form>

        <div class="quick-cats hero-anim d4">
          <span>Populer:</span>
          <?php foreach (array_slice($categories, 0, 5) as $c): ?>
            <a href="<?= e(url('browse.php?cat=' . $c['slug'])) ?>"><?= e($c['icon'] . ' ' . $c['name']) ?></a>
          <?php endforeach; ?>
        </div>

        <div class="hero-cta hero-anim d4">
          <a class="btn btn-glow" href="<?= e(url('pages/report-lost.php')) ?>"><i class="bi bi-megaphone me-2"></i>Lapor Barang Hilang</a>
          <a class="btn btn-ghost-light" href="<?= e(url('pages/report-found.php')) ?>"><i class="bi bi-box-seam me-2"></i>Lapor Barang Temuan</a>
        </div>
      </div>

      <div class="col-lg-5 d-none d-lg-block hero-anim d3">
        <div class="live-panel">
          <div class="live-head"><span><i class="bi bi-broadcast me-2"></i>Laporan Terbaru</span><small>Pembaruan terkini</small></div>
          <?php if ($spotlight): foreach ($spotlight as $r):
              $img = item_image_url($r); ?>
            <a class="live-item" href="<?= e(url('item.php?type=' . $r['type'] . '&id=' . (int)$r['id'])) ?>">
              <span class="live-ico"><?php if ($img): ?><img src="<?= e($img) ?>" alt=""><?php else: ?><?= e($r['category_icon'] ?: '📦') ?><?php endif; ?></span>
              <span>
                <div class="t"><?= e(excerpt($r['title'], 32)) ?></div>
                <div class="s"><?= e(excerpt($r['location'], 28)) ?> &middot; <?= e(time_ago($r['created_at'])) ?></div>
              </span>
              <span class="live-tag <?= e($r['type']) ?>"><?= e(type_label($r['type'])) ?></span>
            </a>
          <?php endforeach; else: ?>
            <div class="live-empty"><i class="bi bi-inbox fs-2 d-block mb-2"></i>Belum ada laporan.<br>Jadilah yang pertama melapor!</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="stats-wrap">
  <div class="container">
    <div class="row g-3 g-lg-4">
      <?php
      $cards = [
          ['bi-search',      $stats['lost'],     'Laporan Kehilangan'],
          ['bi-box-seam',    $stats['found'],    'Barang Ditemukan'],
          ['bi-patch-check', $stats['reunited'], 'Berhasil Kembali'],
          ['bi-people',      $stats['users'],    'Anggota Terdaftar'],
      ];
      foreach ($cards as [$icon, $num, $label]): ?>
        <div class="col-6 col-lg-3 reveal">
          <div class="stat-card">
            <span class="stat-ico"><i class="bi <?= e($icon) ?>"></i></span>
            <div>
              <div class="stat-num" data-count="<?= (int)$num ?>">0</div>
              <div class="stat-label"><?= e($label) ?></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" id="laporan">
  <div class="container">
    <div class="section-head d-flex flex-wrap justify-content-between align-items-end gap-3 reveal">
      <div>
        <div class="section-kicker">Pantauan Terkini</div>
        <h2 class="section-title">Barang yang sedang dicari &amp; ditemukan</h2>
        <p class="section-sub mb-0">Laporan terbaru dari warga kampus. Gunakan filter jenis atau kategori untuk menemukan barang dengan lebih cepat.</p>
      </div>
      <a id="latestMore" class="link-arrow" href="<?= e(url('browse.php')) ?>">Lihat semua barang <i class="bi bi-arrow-right"></i></a>
    </div>

    <div class="d-flex flex-wrap gap-3 align-items-center mb-4 reveal">
      <div class="seg" role="group" aria-label="Jenis laporan">
        <button type="button" class="active" data-filter-type="">Semua</button>
        <button type="button" data-filter-type="lost">Hilang</button>
        <button type="button" data-filter-type="found">Ditemukan</button>
      </div>
    </div>
    <div class="cat-scroll mb-5 reveal">
      <a href="<?= e(url('browse.php')) ?>" class="cat-chip active" data-filter-cat="">Semua Kategori</a>
      <?php foreach ($categories as $c): ?>
        <a href="<?= e(url('browse.php?cat=' . $c['slug'])) ?>" class="cat-chip" data-filter-cat="<?= e($c['slug']) ?>">
          <?= e($c['icon']) ?> <?= e($c['name']) ?> <small><?= (int)$c['total'] ?></small>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($latest): ?>
      <div class="row g-4" id="latestGrid">
        <?php foreach ($latest as $r) render_item_card($r); ?>
      </div>
      <div id="latestEmpty" class="empty-state d-none mt-2">
        <div class="empty-icon"><i class="bi bi-funnel"></i></div>
        <h3 class="h5 fw-bold">Tidak ada di antara laporan terbaru</h3>
        <p class="text-muted mb-3">Coba lihat seluruh arsip untuk filter ini.</p>
        <a class="btn btn-glow" href="<?= e(url('browse.php')) ?>">Buka Halaman Jelajahi</a>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <div class="empty-icon"><i class="bi bi-inbox"></i></div>
        <h3 class="h5 fw-bold">Belum ada laporan</h3>
        <p class="text-muted mb-4">Belum ada laporan yang tercatat saat ini. Jadilah yang pertama melaporkan barang hilang atau temuan.</p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
          <a class="btn btn-glow" href="<?= e(url('pages/report-lost.php')) ?>">Lapor Hilang</a>
          <a class="btn btn-outline-navy" href="<?= e(url('pages/report-found.php')) ?>">Lapor Temuan</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section section-alt" id="cara-kerja">
  <div class="container">
    <div class="section-head text-center reveal">
      <div class="section-kicker">Alur <?= e(APP_NAME) ?></div>
      <h2 class="section-title">Tiga langkah mudah, barang kembali</h2>
      <p class="section-sub mx-auto">Proses pelaporan yang cepat, terverifikasi, dan aman bagi pelapor maupun penemu.</p>
    </div>
    <div class="row g-4">
      <?php
      $steps = [
          ['bi-pencil-square', 'Buat Laporan Singkat',    'Masuk dengan akun Anda, lalu isi nama barang, ciri khusus, lokasi, dan foto. Setiap laporan otomatis mendapat kode pelacakan unik.'],
          ['bi-cpu',           'Pencocokan Otomatis',     'Mesin pencocok ' . APP_NAME . ' menganalisis kemiripan deskripsi, warna, kategori, lokasi, dan tanggal untuk menemukan kandidat terbaik.'],
          ['bi-shield-check',  'Verifikasi & Serah Terima','Konfirmasi ciri unik melalui kontak terlindungi atau verifikasi admin, lalu lakukan serah terima di titik aman kampus.'],
      ];
      foreach ($steps as $i => [$icon, $title, $text]): ?>
        <div class="col-md-4 reveal">
          <div class="step-card">
            <span class="step-no">0<?= $i + 1 ?></span>
            <div class="step-ico"><i class="bi <?= e($icon) ?>"></i></div>
            <h3><?= e($title) ?></h3>
            <p><?= e($text) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section pt-0 pb-5 section-alt">
  <div class="container">
    <div class="cta-band reveal">
      <h2>Menemukan barang yang tertinggal di kampus?</h2>
      <p>Satu laporan singkat dari Anda di <?= e(APP_NAME) ?> sangat berarti untuk mengembalikan barang ke pemilik aslinya.</p>
      <div class="d-flex gap-2 justify-content-center flex-wrap">
        <a class="btn btn-glow btn-lg" href="<?= e(url('pages/report-found.php')) ?>"><i class="bi bi-box-seam me-2"></i>Lapor Barang Temuan</a>
        <a class="btn btn-ghost-light btn-lg" href="<?= e(url('pages/report-lost.php')) ?>"><i class="bi bi-search me-2"></i>Saya Kehilangan</a>
      </div>
    </div>
  </div>
</section>
<?php render_footer();
