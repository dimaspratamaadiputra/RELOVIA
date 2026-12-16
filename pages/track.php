<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/reports.php';

$rawCode = strtoupper(trim((string)($_GET['code'] ?? '')));
$code    = preg_replace('/[^A-Z0-9\-]/', '', $rawCode);
$report  = null;
$error   = '';

if ($rawCode !== '') {
    if (!preg_match('/^[LF]-[A-Z0-9]{4,10}$/', $code)) {
        $error = 'Format kode pelacakan tidak valid. Contoh: L-TMV00001 atau F-TMV00001.';
    } else {
        $type = str_starts_with($code, 'L-') ? 'lost' : 'found';
        $table = report_table($type);
        $loc = $type === 'lost' ? 'location_lost' : 'location_found';
        $dt  = $type === 'lost' ? 'date_lost' : 'date_found';
        $ver = schema_has_report_verification() ? 'r.is_verified,' : '0 AS is_verified,';

        $st = db()->prepare(
            "SELECT '$type' AS type, r.id, r.user_id, r.tracking_code, r.title, r.$loc AS location,
                    r.$dt AS event_date, r.status, $ver r.image, r.created_at, r.updated_at,
                    c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon
             FROM $table r
             JOIN categories c ON c.id = r.category_id
             WHERE r.tracking_code = ? LIMIT 1"
        );
        $st->execute([$code]);
        $row = $st->fetch();
        if (!$row) {
            $error = "Laporan dengan kode \"$code\" tidak ditemukan.";
        } else {
            $row['user_id'] = $row['user_id'] !== null ? (int)$row['user_id'] : null;
            $report = $row;
        }
    }
}

render_header('Lacak Barang', [
    'active' => 'track',
    'description' => 'Lacak status laporan barang hilang atau temuan menggunakan kode pelacakan ' . APP_NAME . '.',
]);
?>
<section class="page-hero">
  <div class="container">
    <h1>Lacak Status Laporan</h1>
    <p>Masukkan kode pelacakan (contoh: <code>L-TMV00001</code> atau <code>F-TMV00001</code>) untuk memantau progres barang di <?= e(APP_NAME) ?>.</p>
  </div>
</section>

<section class="section pt-4">
  <div class="container">
    <form class="filter-panel mb-4 mx-auto" style="max-width:720px;margin-top:-3.2rem" method="get" action="<?= e(url('pages/track.php')) ?>">
      <div class="row g-2 align-items-center">
        <div class="col-sm">
          <div class="input-icon">
            <i class="bi bi-upc-scan"></i>
            <input class="form-control text-uppercase" type="text" name="code" value="<?= e($code) ?>" maxlength="12" placeholder="Masukkan kode pelacakan (mis. L-TMV00001)" aria-label="Kode pelacakan" required>
          </div>
        </div>
        <div class="col-sm-auto d-grid">
          <button class="btn btn-glow px-4" type="submit"><i class="bi bi-search me-2"></i>Lacak Sekarang</button>
        </div>
      </div>
    </form>

    <?php if ($error !== ''): ?>
      <div class="empty-state mx-auto" style="max-width:640px">
        <div class="empty-icon"><i class="bi bi-search"></i></div>
        <h2 class="h5 fw-bold">Laporan Tidak Ditemukan</h2>
        <p class="text-muted mb-0"><?= e($error) ?></p>
      </div>
    <?php elseif ($report):
        $canViewFull = $report['status'] !== 'closed' || can_manage_report($report);
        [$sLabel, $sClass] = status_info($report['type'], $report['status']);
        $stepIdx = match ($report['status']) {
            'open'     => 1,
            'matched'  => 2,
            'reunited' => 3,
            default    => 0,
        };
    ?>
      <div class="panel mx-auto" style="max-width:720px">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
          <div>
            <div class="small text-muted mb-1">Kode Pelacakan: <code class="fs-6"><?= e($report['tracking_code']) ?></code></div>
            <h2 class="h4 fw-bold mb-1"><?= $canViewFull ? e($report['title']) : 'Laporan Ditutup' ?></h2>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <span class="badge-soft <?= e($report['type']) ?>"><?= e(type_label($report['type'])) ?></span>
            <span class="badge-soft status-<?= e($sClass) ?>"><?= e($sLabel) ?></span>
            <?php if ($canViewFull && !empty($report['is_verified'])): ?>
              <span class="badge-soft status-success"><i class="bi bi-patch-check-fill"></i>Terverifikasi</span>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($report['status'] === 'closed'): ?>
          <div class="notice mb-3">
            <i class="bi bi-lock"></i>
            <div>Laporan ini berstatus <strong>CLOSED</strong> (disembunyikan dari publik oleh pelapor atau admin).</div>
          </div>
        <?php else: ?>
          <div class="row g-2 my-3 text-center">
            <?php foreach ([
                1 => ['bi-file-earmark-check', 'Dilaporkan', 'Laporan aktif'],
                2 => ['bi-stars', 'Pencocokan', 'Kandidat ditemukan'],
                3 => ['bi-patch-check', 'Selesai', 'Barang dikembalikan'],
            ] as $idx => [$ic, $stTitle, $stSub]):
                $done = $stepIdx >= $idx;
            ?>
              <div class="col-4">
                <div class="p-2 rounded-4 border <?= $done ? 'border-primary bg-primary bg-opacity-10' : 'bg-light' ?>">
                  <i class="bi <?= e($ic) ?> fs-4 <?= $done ? 'text-primary' : 'text-muted' ?>"></i>
                  <div class="fw-bold small mt-1"><?= e($stTitle) ?></div>
                  <div class="text-muted" style="font-size:.72rem"><?= e($stSub) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ($canViewFull): ?>
          <ul class="meta-list mb-3">
            <li><span class="mi"><i class="bi bi-tag"></i></span><div><div class="ml">Kategori</div><div class="mv"><?= e(($report['category_icon'] ?: '📦') . ' ' . $report['category_name']) ?></div></div></li>
            <li><span class="mi"><i class="bi bi-geo-alt"></i></span><div><div class="ml">Lokasi</div><div class="mv"><?= e($report['location']) ?></div></div></li>
            <li><span class="mi"><i class="bi bi-calendar-event"></i></span><div><div class="ml">Tanggal Kejadian</div><div class="mv"><?= e(format_date_id($report['event_date'])) ?></div></div></li>
            <li><span class="mi"><i class="bi bi-clock-history"></i></span><div><div class="ml">Pembaruan Terakhir</div><div class="mv"><?= e(format_datetime_id($report['updated_at'])) ?></div></div></li>
          </ul>
          <a class="btn btn-glow" href="<?= e(url('item.php?type=' . $report['type'] . '&id=' . (int)$report['id'])) ?>">
            <i class="bi bi-eye me-2"></i>Lihat Detail Laporan
          </a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="empty-state mx-auto" style="max-width:640px">
        <div class="empty-icon"><i class="bi bi-upc-scan"></i></div>
        <h2 class="h5 fw-bold">Pantau Progres Laporan Anda</h2>
        <p class="text-muted mb-3">Kode pelacakan diberikan otomatis saat Anda membuat laporan barang hilang atau temuan.</p>
        <a class="btn btn-outline-navy" href="<?= e(url('browse.php')) ?>">Jelajahi Semua Barang</a>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php render_footer();
