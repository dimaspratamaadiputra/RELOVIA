<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/admin_layout.php';

require_admin();

$range = in_array($_GET['range'] ?? '', ['7d', '14d', '30d', '6m'], true) ? (string)$_GET['range'] : '14d';
$stats = admin_dashboard_stats();
$ts    = admin_reports_timeseries($range);
$cats  = admin_category_distribution();
$unver = admin_unverified_reports(6);
$logs  = admin_recent_logs(8);
$hasVer = schema_has_report_verification();

$statusDonut = [
    'labels' => ['Aktif (LOST/FOUND)', 'Cocok (MATCHED)', 'Dikembalikan (COMPLETED)', 'Ditutup (CLOSED)'],
    'values' => [
        $stats['lost']['open'] + $stats['found']['open'],
        $stats['lost']['matched'] + $stats['found']['matched'],
        $stats['lost']['reunited'] + $stats['found']['reunited'],
        $stats['lost']['closed'] + $stats['found']['closed'],
    ],
    'colors' => ['#2563eb', '#f59e0b', '#10b981', '#94a3b8'],
];

$maxCatTotal = max(1, ...array_map(fn($c) => (int)$c['lost_count'] + (int)$c['found_count'], $cats ?: [['lost_count' => 0, 'found_count' => 0]]));
$retDash = 'admin/index.php' . ($range !== '14d' ? '?range=' . $range : '');

render_admin_start('Dashboard Admin', 'dashboard', ['subtitle' => 'Ringkasan statistik nyata & kendali operasional sistem']);
?>

<div class="row g-3 g-lg-4 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="kpi-card">
      <div class="kpi-top">
        <div>
          <div class="kpi-label">Total Pengguna</div>
          <div class="kpi-val"><?= number_format($stats['users']['total'], 0, ',', '.') ?></div>
        </div>
        <span class="kpi-ico blue"><i class="bi bi-people-fill"></i></span>
      </div>
      <div class="kpi-foot">
        <span><strong class="text-success"><?= (int)$stats['users']['active'] ?></strong> aktif</span>
        <span><strong><?= (int)$stats['users']['admins'] ?></strong> admin</span>
        <span>+<?= (int)$stats['users']['new_week'] ?> minggu ini</span>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="kpi-card">
      <div class="kpi-top">
        <div>
          <div class="kpi-label">Barang Hilang</div>
          <div class="kpi-val"><?= number_format($stats['lost']['total'], 0, ',', '.') ?></div>
        </div>
        <span class="kpi-ico navy"><i class="bi bi-search"></i></span>
      </div>
      <div class="kpi-foot">
        <span><strong><?= (int)$stats['lost']['open'] ?></strong> aktif</span>
        <span><strong><?= (int)$stats['lost']['matched'] ?></strong> matched</span>
        <?php if ($hasVer): ?><span><strong><?= (int)$stats['lost']['verified'] ?></strong> terverifikasi</span><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="kpi-card">
      <div class="kpi-top">
        <div>
          <div class="kpi-label">Barang Ditemukan</div>
          <div class="kpi-val"><?= number_format($stats['found']['total'], 0, ',', '.') ?></div>
        </div>
        <span class="kpi-ico cyan"><i class="bi bi-box-seam-fill"></i></span>
      </div>
      <div class="kpi-foot">
        <span><strong><?= (int)$stats['found']['open'] ?></strong> aktif</span>
        <span><strong><?= (int)$stats['found']['matched'] ?></strong> matched</span>
        <?php if ($hasVer): ?><span><strong><?= (int)$stats['found']['verified'] ?></strong> terverifikasi</span><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="kpi-card">
      <div class="kpi-top">
        <div>
          <div class="kpi-label">Berhasil Dikembalikan</div>
          <div class="kpi-val"><?= number_format($stats['reunited_total'], 0, ',', '.') ?></div>
        </div>
        <span class="kpi-ico green"><i class="bi bi-patch-check-fill"></i></span>
      </div>
      <div class="kpi-foot">
        <span><strong><?= (int)$stats['lost']['reunited'] ?></strong> lap. hilang</span>
        <span><strong><?= (int)$stats['found']['reunited'] ?></strong> lap. temuan</span>
        <span><strong><?= (int)$stats['matches']['confirmed'] ?></strong> match dikonfirmasi</span>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <a class="mini-stat" href="<?= e(url('admin/reports.php?verified=0')) ?>">
      <span class="mini-stat-ico kpi-ico amber"><i class="bi bi-shield-exclamation"></i></span>
      <div>
        <div class="fw-bold fs-5 lh-1"><?= number_format($stats['unverified_total'], 0, ',', '.') ?></div>
        <div class="small text-muted">Menunggu Verifikasi</div>
      </div>
    </a>
  </div>
  <div class="col-6 col-lg-3">
    <a class="mini-stat" href="<?= e(url('admin/matches.php')) ?>">
      <span class="mini-stat-ico kpi-ico blue"><i class="bi bi-stars"></i></span>
      <div>
        <div class="fw-bold fs-5 lh-1"><?= number_format($stats['matches']['pending'], 0, ',', '.') ?></div>
        <div class="small text-muted">Kecocokan Menunggu</div>
      </div>
    </a>
  </div>
  <div class="col-6 col-lg-3">
    <a class="mini-stat" href="<?= e(url('admin/categories.php')) ?>">
      <span class="mini-stat-ico kpi-ico cyan"><i class="bi bi-tags"></i></span>
      <div>
        <div class="fw-bold fs-5 lh-1"><?= number_format($stats['categories_total'], 0, ',', '.') ?></div>
        <div class="small text-muted">Kategori Aktif</div>
      </div>
    </a>
  </div>
  <div class="col-6 col-lg-3">
    <a class="mini-stat" href="<?= e(url('admin/logs.php')) ?>">
      <span class="mini-stat-ico kpi-ico navy"><i class="bi bi-activity"></i></span>
      <div>
        <div class="fw-bold fs-5 lh-1"><?= number_format($stats['logs_today'], 0, ',', '.') ?></div>
        <div class="small text-muted">Aksi Admin Hari Ini</div>
      </div>
    </a>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="panel h-100">
      <div class="panel-head flex-wrap">
        <div>
          <h2>Grafik Laporan Berdasarkan Waktu</h2>
          <div class="small text-muted">Data langsung dari tabel laporan hilang &amp; temuan</div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <div class="seg" role="group" aria-label="Tipe grafik">
            <button type="button" class="active" data-chart-mode="line"><i class="bi bi-graph-up me-1"></i>Garis</button>
            <button type="button" data-chart-mode="bar"><i class="bi bi-bar-chart me-1"></i>Batang</button>
          </div>
          <div class="seg" role="group" aria-label="Rentang waktu">
            <?php foreach (['7d' => '7H', '14d' => '14H', '30d' => '30H', '6m' => '6B'] as $rk => $rl): ?>
              <a class="<?= $range === $rk ? 'active' : '' ?>" href="<?= e(url('admin/index.php?range=' . $rk)) ?>"><?= e($rl) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="chart-legend mb-3">
        <span><i class="legend-dot" style="background:#2563eb"></i>Barang Hilang</span>
        <span><i class="legend-dot" style="background:#06b6d4"></i>Barang Temuan</span>
        <span><i class="legend-dot" style="background:#10b981"></i>Dikembalikan (COMPLETED)</span>
      </div>

      <div class="chart-wrap" data-timeseries-chart data-chart="<?= e(json_encode($ts, JSON_UNESCAPED_UNICODE)) ?>">
        <canvas aria-label="Grafik laporan berdasarkan waktu"></canvas>
        <div class="chart-tooltip"></div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="panel h-100 d-flex flex-column justify-content-between">
      <div class="panel-head">
        <div>
          <h2>Komposisi Status</h2>
          <div class="small text-muted"><?= number_format($stats['reports_total'], 0, ',', '.') ?> total laporan</div>
        </div>
      </div>

      <div class="chart-wrap-donut my-2" data-donut-chart data-chart="<?= e(json_encode($statusDonut)) ?>">
        <canvas aria-label="Komposisi status laporan"></canvas>
      </div>

      <div class="d-grid gap-2 mt-3">
        <?php foreach ($statusDonut['labels'] as $i => $lbl): ?>
          <div class="d-flex justify-content-between align-items-center small">
            <span class="d-inline-flex align-items-center gap-2">
              <i class="legend-dot" style="background:<?= e($statusDonut['colors'][$i]) ?>"></i>
              <span class="text-muted"><?= e($lbl) ?></span>
            </span>
            <strong><?= number_format($statusDonut['values'][$i], 0, ',', '.') ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-7">
    <div class="panel h-100">
      <div class="panel-head">
        <div>
          <h2>Antrean Verifikasi Laporan</h2>
          <div class="small text-muted">Laporan aktif terbaru yang belum diverifikasi admin</div>
        </div>
        <a class="link-arrow small" href="<?= e(url('admin/reports.php?verified=0')) ?>">Lihat semua <i class="bi bi-arrow-right"></i></a>
      </div>

      <?php if (!$hasVer): ?>
        <p class="text-muted mb-0">Kolom verifikasi belum ada di database. Import ulang <code>database/campus_lost_found.sql</code> (cadangkan data dulu) untuk mengaktifkan antrean verifikasi.</p>
      <?php elseif ($unver): ?>
        <div class="table-responsive">
          <table class="table table-modern align-middle mb-0">
            <thead><tr><th>Laporan</th><th>Pelapor</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($unver as $r): [$sLbl, $sCls] = status_info($r['type'], $r['status']); ?>
              <tr>
                <td>
                  <a class="fw-bold text-decoration-none" href="<?= e(url('item.php?type=' . $r['type'] . '&id=' . (int)$r['id'])) ?>">
                    <?= e(excerpt($r['title'], 36)) ?>
                  </a>
                  <div class="small text-muted">
                    <span class="badge-soft <?= e($r['type']) ?> me-1"><?= e(type_label($r['type'])) ?></span>
                    <code><?= e($r['tracking_code']) ?></code>
                  </div>
                </td>
                <td class="small"><?= e($r['owner_name']) ?></td>
                <td><span class="badge-soft status-<?= e($sCls) ?>"><?= e($sLbl) ?></span></td>
                <td class="text-end text-nowrap">
                  <form method="post" action="<?= e(url('pages/report-action.php')) ?>" class="d-inline"
                        data-modal-confirm="Tandai laporan &quot;<?= e($r['title']) ?>&quot; sebagai terverifikasi?"
                        data-modal-title="Verifikasi Laporan"
                        data-modal-btn="Verifikasi"
                        data-modal-variant="success">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="verify">
                    <input type="hidden" name="type" value="<?= e($r['type']) ?>">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="return" value="<?= e($retDash) ?>">
                    <button class="btn btn-sm btn-outline-success" type="submit" title="Verifikasi"><i class="bi bi-patch-check me-1"></i>Verifikasi</button>
                  </form>
                  <button class="btn btn-sm btn-outline-danger" type="button" title="Hapus laporan palsu"
                          data-fake-delete
                          data-type="<?= e($r['type']) ?>"
                          data-id="<?= (int)$r['id'] ?>"
                          data-code="<?= e($r['tracking_code']) ?>"
                          data-title="<?= e($r['title']) ?>"
                          data-return="<?= e($retDash) ?>">
                    <i class="bi bi-shield-x"></i>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="text-center py-4 text-muted">
          <i class="bi bi-patch-check-fill fs-2 text-success d-block mb-2"></i>
          Semua laporan aktif telah diverifikasi.
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="panel h-100">
      <div class="panel-head">
        <div>
          <h2>Laporan per Kategori</h2>
          <div class="small text-muted">Perbandingan hilang vs ditemukan</div>
        </div>
        <a class="link-arrow small" href="<?= e(url('admin/categories.php')) ?>">Kelola <i class="bi bi-arrow-right"></i></a>
      </div>

      <div class="cat-bar-list">
        <?php foreach ($cats as $c):
            $lc  = (int)$c['lost_count'];
            $fc  = (int)$c['found_count'];
            $tot = $lc + $fc;
            $lw  = round(($lc / $maxCatTotal) * 100, 1);
            $fw  = round(($fc / $maxCatTotal) * 100, 1);
        ?>
          <div class="cat-bar-item">
            <div class="cb-head">
              <span><?= e(($c['icon'] ?: '📦') . ' ' . $c['name']) ?></span>
              <span class="text-muted"><?= $tot ?> <span class="xsmall">(<?= $lc ?>H / <?= $fc ?>D)</span></span>
            </div>
            <div class="cat-bar-track" title="Hilang: <?= $lc ?>, Ditemukan: <?= $fc ?>">
              <div class="cat-bar-lost" style="width:<?= $lw ?>%"></div>
              <div class="cat-bar-found" style="width:<?= $fw ?>%"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <div>
      <h2>Riwayat Aktivitas Admin Terbaru</h2>
      <div class="small text-muted">Rekam jejak audit tindakan admin di sistem</div>
    </div>
    <a class="link-arrow small" href="<?= e(url('admin/logs.php')) ?>">Lihat semua log <i class="bi bi-arrow-right"></i></a>
  </div>
  <?php if ($logs): ?>
    <div class="table-responsive">
      <table class="table table-modern align-middle mb-0">
        <thead><tr><th>Waktu</th><th>Admin</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $l): [$aLabel, $aIcon, $aColor] = admin_log_meta($l['action']); ?>
          <tr>
            <td class="text-muted small text-nowrap"><?= e(format_datetime_id($l['created_at'])) ?></td>
            <td class="small fw-semibold"><?= e($l['admin_name'] ?? 'Sistem') ?></td>
            <td><span class="badge-soft tl-<?= e($aColor) ?>"><i class="bi <?= e($aIcon) ?>"></i><?= e($aLabel) ?></span></td>
            <td class="small"><?= e($l['details'] ?? '-') ?></td>
            <td class="small text-muted text-nowrap"><code><?= e($l['ip_address'] ?? '-') ?></code></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="text-muted mb-0">Belum ada aktivitas admin yang tercatat.</p>
  <?php endif; ?>
</div>

<?php render_admin_end();
