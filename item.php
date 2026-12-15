<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/reports.php';
require_once __DIR__ . '/includes/match_ui.php';

$type = valid_type($_GET['type'] ?? null);
$id   = (int)($_GET['id'] ?? 0);
$r    = $type ? get_report($type, $id) : null;

if ($r && $r['status'] === 'closed' && !can_manage_report($r)) $r = null;

if (!$r) abort_http(404, 'Laporan tidak ditemukan, sudah dihapus, atau tautannya keliru.');

$img      = item_image_url($r);
[$sLabel, $sClass] = status_info($r['type'], $r['status']);
$isLost   = $r['type'] === 'lost';
$similar  = get_similar($r, 3);
$recs     = ($manage_ = can_manage_report($r)) && in_array($r['status'], ['open', 'matched'], true) ? match_recommendations($r['type'], (int)$r['id'], 10) : [];
$showRecs = $manage_ && in_array($r['status'], ['open', 'matched'], true);
$manage   = can_manage_report($r);
$isOwner  = is_report_owner($r);
$logged   = (bool)current_user_id();
$active   = in_array($r['status'], ['open', 'matched'], true);
$selfUrl  = 'item.php?type=' . $r['type'] . '&id=' . (int)$r['id'];
$dateLbl  = $isLost ? 'Tanggal & Jam Hilang' : 'Tanggal Ditemukan';
$placeLbl = $isLost ? 'Lokasi Kehilangan' : 'Lokasi Ditemukan';
$dateVal  = format_date_id($r['event_date']) . ($isLost && !empty($r['event_time']) ? ', ± ' . substr((string)$r['event_time'], 0, 5) . ' WIB' : '');

render_header($r['title'], ['active' => 'browse', 'description' => excerpt($r['description'], 150)]);
?>
<section class="section pb-0 pt-4">
  <div class="container">
    <nav class="crumb mb-3" aria-label="Breadcrumb">
      <a href="<?= e(url('index.php')) ?>">Beranda</a> <span class="text-muted mx-1">/</span>
      <a href="<?= e(url('browse.php?type=' . $r['type'])) ?>"><?= e(type_label($r['type'])) ?></a> <span class="text-muted mx-1">/</span>
      <span class="text-muted"><?= e(excerpt($r['title'], 40)) ?></span>
    </nav>

    <div class="row g-4 g-lg-5">
      <div class="col-lg-7">
        <div class="detail-media grad-<?= gradient_index($r['category_slug']) ?> reveal">
          <?php if ($img): ?>
            <img src="<?= e($img) ?>" alt="<?= e($r['title']) ?>">
          <?php else: ?>
            <span class="item-emoji" aria-hidden="true"><?= e($r['category_icon'] ?: '📦') ?></span>
          <?php endif; ?>
          <span class="type-badge type-<?= e($r['type']) ?>"><?= e(type_label($r['type'])) ?></span>
        </div>

        <div class="mt-4 reveal">
          <h2 class="h5 fw-bold mb-3">Deskripsi Barang</h2>
          <p class="desc-text"><?= e($r['description']) ?></p>
        </div>

        <?php if ($manage): ?>
          <div class="panel manage-panel mt-4 reveal">
            <div class="panel-head">
              <h2><i class="bi bi-gear me-2"></i><?= $isOwner ? 'Kelola Laporan Anda' : 'Kelola (Admin)' ?></h2>
              <?php if ($isOwner): ?><span class="badge-soft lost">Laporan Anda</span><?php endif; ?>
            </div>

            <form method="post" action="<?= e(url('pages/report-action.php')) ?>" class="row g-2 align-items-end mb-3">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="set_status">
              <input type="hidden" name="type" value="<?= e($r['type']) ?>">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <input type="hidden" name="return" value="<?= e($selfUrl) ?>">
              <div class="col-sm">
                <label class="form-label small fw-bold mb-1" for="statusSel">Ubah status</label>
                <select class="form-select" id="statusSel" name="status">
                  <?php foreach (status_options($r['type'], allowed_statuses()) as $val => $label): ?>
                    <option value="<?= e($val) ?>" <?= $r['status'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-sm-auto"><button class="btn btn-outline-navy w-100" type="submit"><i class="bi bi-arrow-repeat me-1"></i>Simpan status</button></div>
            </form>
            <p class="small text-muted mb-3">
              <strong>LOST/FOUND</strong> = masih aktif &middot; <strong>COMPLETED</strong> = barang sudah kembali &middot; <strong>CLOSED</strong> = disembunyikan.
              <?= is_admin() ? 'MATCHED dapat diatur admin.' : 'Status MATCHED diatur oleh admin/sistem pencocokan.' ?>
            </p>

            <div class="d-flex flex-wrap gap-2">
              <?php if (can_edit_report($r)): ?>
                <a class="btn btn-glow" href="<?= e(url('pages/report-edit.php?type=' . $r['type'] . '&id=' . (int)$r['id'])) ?>"><i class="bi bi-pencil-square me-1"></i>Edit laporan</a>
              <?php else: ?>
                <button class="btn btn-outline-secondary" type="button" disabled title="Ubah status dulu untuk membuka kembali"><i class="bi bi-lock me-1"></i>Edit terkunci (COMPLETED)</button>
              <?php endif; ?>
              <?php if (can_delete_report($r)): ?>
                <form method="post" action="<?= e(url('pages/report-action.php')) ?>" data-confirm="Hapus laporan &quot;<?= e($r['title']) ?>&quot; secara permanen? Tindakan ini tidak dapat dibatalkan.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="type" value="<?= e($r['type']) ?>">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash me-1"></i>Hapus laporan</button>
                </form>
              <?php else: ?>
                <span class="small text-muted align-self-center"><i class="bi bi-info-circle me-1"></i>Laporan MATCHED/COMPLETED hanya dapat dihapus admin.</span>
              <?php endif; ?>
            </div>
            <div class="small text-muted mt-3"><i class="bi bi-upc-scan me-1"></i>Kode pelacakan: <code class="fs-6"><?= e($r['tracking_code']) ?></code></div>
          </div>
        <?php endif; ?>
      </div>

      <div class="col-lg-5">
        <div class="detail-card sticky-lg reveal">
          <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge-soft <?= e($r['type']) ?>"><i class="bi <?= $isLost ? 'bi-search' : 'bi-box-seam' ?>"></i><?= e(type_label($r['type'])) ?></span>
            <span class="badge-soft status-<?= e($sClass) ?>"><?= e($sLabel) ?></span>
            <?php if (!empty($r['is_verified'])): ?>
              <span class="badge-soft status-success" title="Laporan telah diverifikasi oleh admin"><i class="bi bi-patch-check-fill"></i>Terverifikasi</span>
            <?php endif; ?>
          </div>
          <h1 class="h3 fw-bold mb-1"><?= e($r['title']) ?></h1>
          <div class="text-muted small mb-3">Dilaporkan <?= e(time_ago($r['created_at'])) ?> oleh <?= e(first_name($r['reporter_name'])) ?></div>

          <ul class="meta-list">
            <li><span class="mi"><i class="bi bi-tag"></i></span><div><div class="ml">Kategori</div><div class="mv"><?= e($r['category_icon'] . ' ' . $r['category_name']) ?></div></div></li>
            <li><span class="mi"><i class="bi bi-geo-alt"></i></span><div><div class="ml"><?= e($placeLbl) ?></div><div class="mv"><?= e($r['location']) ?></div></div></li>
            <li><span class="mi"><i class="bi bi-calendar-event"></i></span><div><div class="ml"><?= e($dateLbl) ?></div><div class="mv"><?= e($dateVal) ?></div></div></li>
            <?php if (!empty($r['color'])): ?>
              <li><span class="mi"><i class="bi bi-palette"></i></span><div><div class="ml">Warna</div><div class="mv"><?= e($r['color']) ?></div></div></li>
            <?php endif; ?>
            <?php if (!empty($r['brand'])): ?>
              <li><span class="mi"><i class="bi bi-award"></i></span><div><div class="ml">Merek</div><div class="mv"><?= e($r['brand']) ?></div></div></li>
            <?php endif; ?>
            <?php if (!$isLost && !empty($r['storage_location'])): ?>
              <li><span class="mi"><i class="bi bi-building"></i></span><div><div class="ml">Disimpan di</div><div class="mv"><?= e($r['storage_location']) ?></div></div></li>
            <?php endif; ?>
          </ul>

          <div class="d-grid gap-2 mt-3">
            <?php if ($isOwner): ?>
              <div class="notice"><i class="bi bi-person-check"></i><div>Ini laporan Anda. Pengguna lain akan melihat tombol WhatsApp untuk menghubungi Anda.</div></div>
            <?php elseif ($active && $r['has_wa']): ?>
              <?php if ($logged): ?>
                <a class="btn btn-wa" href="<?= e(url('pages/contact.php?type=' . $r['type'] . '&id=' . (int)$r['id'])) ?>"><i class="bi bi-whatsapp me-2"></i>Hubungi <?= $isLost ? 'pelapor' : 'penemu' ?> via WhatsApp</a>
              <?php else: ?>
                <a class="btn btn-wa" href="<?= e(url('auth/login.php?next=' . rawurlencode($selfUrl))) ?>"><i class="bi bi-box-arrow-in-right me-2"></i>Masuk untuk menghubungi via WhatsApp</a>
              <?php endif; ?>
            <?php elseif (!$active): ?>
              <div class="notice"><i class="bi bi-check-circle"></i><div>Laporan ini sudah <?= $r['status'] === 'reunited' ? 'selesai (COMPLETED)' : 'ditutup' ?>.</div></div>
            <?php endif; ?>

            <?php if (!$isOwner && $active): ?>
              <?php if ($isLost): ?>
                <a class="btn btn-outline-navy" href="<?= e(url('pages/report-found.php?from=lost&id=' . (int)$r['id'])) ?>"><i class="bi bi-box-seam me-2"></i>Saya menemukan barang serupa</a>
              <?php else: ?>
                <a class="btn btn-outline-navy" href="<?= e(url('pages/report-lost.php?from=found&id=' . (int)$r['id'])) ?>"><i class="bi bi-search me-2"></i>Saya kehilangan barang serupa</a>
              <?php endif; ?>
            <?php endif; ?>
            <button class="btn btn-outline-navy" type="button" id="shareBtn"><i class="bi bi-share me-2"></i><span>Bagikan</span></button>
          </div>

          <div class="notice mt-3">
            <i class="bi bi-shield-lock"></i>
            <div>Nomor pelapor disembunyikan dari publik. Hanya pengguna yang masuk yang dapat membuka WhatsApp, dan setiap pembukaan tercatat.</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($showRecs): ?>
<section class="section pb-0" id="rekomendasi">
  <div class="container">
    <div class="section-head reveal">
      <div class="section-kicker">Smart Matching</div>
      <h2 class="section-title h3">Rekomendasi barang yang mungkin cocok</h2>
    </div>
    <?php render_match_disclaimer(); ?>
    <?php if ($recs): ?>
      <div class="match-grid mt-3">
        <?php foreach ($recs as $m) render_match_card($m, ['return' => $selfUrl]); ?>
      </div>
    <?php else: ?>
      <div class="empty-state mt-3">
        <div class="empty-icon"><i class="bi bi-stars"></i></div>
        <p class="text-muted mb-0">Belum ada rekomendasi. Setiap laporan baru dicocokkan otomatis, dan Anda akan menerima notifikasi bila ada yang mirip.</p>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="section-head d-flex justify-content-between align-items-end flex-wrap gap-2 reveal">
      <div>
        <div class="section-kicker">Mungkin Cocok</div>
        <h2 class="section-title h3">Laporan <?= $isLost ? 'temuan' : 'kehilangan' ?> serupa</h2>
      </div>
      <a class="link-arrow" href="<?= e(url('browse.php?type=' . ($isLost ? 'found' : 'lost') . '&cat=' . $r['category_slug'])) ?>">Lihat lainnya <i class="bi bi-arrow-right"></i></a>
    </div>
    <?php if ($similar): ?>
      <div class="row g-4">
        <?php foreach ($similar as $s) render_item_card($s); ?>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <div class="empty-icon"><i class="bi bi-binoculars"></i></div>
        <p class="text-muted mb-0">Belum ada laporan <?= $isLost ? 'temuan' : 'kehilangan' ?> di kategori ini.</p>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php render_footer();
