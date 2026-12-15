<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/match_ui.php';
require_once __DIR__ . '/../includes/admin_layout.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    if (($_POST['action'] ?? '') === 'rerun') {
        $t0 = microtime(true);
        $r = match_run_all(500, true);
        admin_log(db(), 'match_rerun', 'report_matches', null, "Pencocokan ulang: {$r['reports']} laporan, {$r['matches']} rekomendasi, {$r['new']} baru, {$r['notified']} notifikasi");
        flash('success', sprintf('Pencocokan ulang selesai (%.1f dtk): %d laporan dinilai, %d rekomendasi (%d baru), %d notifikasi terkirim.',
            microtime(true) - $t0, $r['reports'], $r['matches'], $r['new'], $r['notified']));
    }
    redirect(url('admin/matches.php'));
}

$st0 = (string)($_GET['status'] ?? 'pending');
if ($st0 === 'all') $st0 = '';
$f = [
    'status' => in_array($st0, ['pending', 'confirmed', 'rejected', ''], true) ? $st0 : 'pending',
    'min'    => max(0, min(100, (int)($_GET['min'] ?? 0))),
];
$total = admin_count_matches($f);
$pages = max(1, (int)ceil($total / USERS_PER_PAGE));
$page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
$rows  = admin_list_matches($f, USERS_PER_PAGE, ($page - 1) * USERS_PER_PAGE);
$stats = admin_match_stats();
$keep  = ['status' => $f['status'] === '' ? 'all' : $f['status']] + ($f['min'] ? ['min' => $f['min']] : []);
$ret   = 'admin/matches.php?' . http_build_query(array_merge($keep, $page > 1 ? ['page' => $page] : []));

render_admin_start('Smart Matching', 'matches', ['subtitle' => 'Tinjau dan konfirmasi rekomendasi kecocokan barang hilang & temuan']);
?>

<?php render_match_disclaimer(); ?>

<div class="d-flex flex-wrap gap-3 justify-content-between align-items-center my-3">
  <div class="seg flex-wrap" role="group">
    <?php foreach (['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'rejected' => 'Ditolak', '' => 'Semua'] as $k => $label): ?>
      <a class="<?= $f['status'] === (string)$k ? 'active' : '' ?>" href="<?= e(url('admin/matches.php?' . http_build_query(array_filter(['status' => $k === '' ? 'all' : $k, 'min' => $f['min'] ?: null])))) ?>">
        <?= e($label) ?><?= $k !== '' ? ' (' . (int)$stats[$k] . ')' : '' ?>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="d-flex flex-wrap gap-2 align-items-center">
    <form method="get" class="d-flex gap-2 align-items-center">
      <input type="hidden" name="status" value="<?= e($f['status'] === '' ? 'all' : $f['status']) ?>">
      <label class="small text-muted" for="min">Skor minimal</label>
      <select class="form-select form-select-sm" id="min" name="min" data-autosubmit style="width:auto">
        <?php foreach ([0, 55, 75] as $v): ?><option value="<?= $v ?>" <?= $f['min'] === $v ? 'selected' : '' ?>><?= $v === 0 ? 'Semua' : '≥ ' . $v ?></option><?php endforeach; ?>
      </select>
    </form>

    <form method="post" action="<?= e(url('admin/matches.php')) ?>"
          data-modal-confirm="Jalankan ulang pencocokan untuk semua laporan aktif? Notifikasi hanya dikirim untuk pasangan baru."
          data-modal-title="Jalankan Ulang Pencocokan"
          data-modal-btn="Jalankan Sekarang"
          data-modal-variant="primary">
      <?= csrf_field() ?><input type="hidden" name="action" value="rerun">
      <button class="btn btn-glow btn-sm" type="submit"><i class="bi bi-arrow-repeat me-1"></i>Jalankan Ulang</button>
    </form>
  </div>
</div>

<div class="panel p-0 overflow-hidden">
  <div class="table-responsive">
    <table class="table table-modern align-middle mb-0">
      <thead><tr><th>Skor</th><th>Laporan Hilang</th><th>Laporan Temuan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><div class="score-mini score-<?= e($r['level']) ?>"><?= (int)round((float)$r['similarity_score']) ?>%</div><div class="small text-muted"><?= e($r['label']) ?></div></td>
          <td><a class="fw-bold text-decoration-none" href="<?= e(url('item.php?type=lost&id=' . (int)$r['lost_id'])) ?>"><?= e(excerpt($r['lost_title'], 38)) ?></a>
              <div class="small text-muted"><?= e($r['lost_owner']) ?> &middot; <?= e(status_info('lost', $r['lost_status'])[0]) ?></div></td>
          <td><a class="fw-bold text-decoration-none" href="<?= e(url('item.php?type=found&id=' . (int)$r['found_id'])) ?>"><?= e(excerpt($r['found_title'], 38)) ?></a>
              <div class="small text-muted"><?= e($r['found_owner']) ?> &middot; <?= e(status_info('found', $r['found_status'])[0]) ?></div></td>
          <td><span class="badge-soft <?= ['pending' => 'status-primary', 'confirmed' => 'status-warn', 'rejected' => 'status-muted'][$r['status']] ?>"><?= e(['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'rejected' => 'Ditolak'][$r['status']]) ?></span>
              <?php if ($r['notified_at']): ?><div class="small text-muted mt-1"><i class="bi bi-bell"></i> dinotifikasi</div><?php endif; ?></td>
          <td class="text-end text-nowrap">
            <?php
            $acts = $r['status'] === 'pending'
                ? [
                    'confirm' => ['Konfirmasi', 'btn-glow', 'bi-check2-circle', 'Tandai kedua laporan sebagai MATCHED?', 'success'],
                    'reject'  => ['Tolak', 'btn-outline-danger', 'bi-x-lg', 'Tolak rekomendasi ini?', 'danger'],
                  ]
                : ($r['status'] === 'confirmed'
                    ? ['reject' => ['Batalkan', 'btn-outline-danger', 'bi-x-lg', 'Batalkan konfirmasi? Status MATCHED dikembalikan bila tak ada kecocokan lain.', 'warning']]
                    : []);
            foreach ($acts as $act => [$label, $cls, $ic, $cf, $variant]): ?>
              <form method="post" action="<?= e(url('pages/match-action.php')) ?>" class="d-inline"
                    data-modal-confirm="<?= e($cf) ?>"
                    data-modal-title="<?= e($label) ?> Kecocokan"
                    data-modal-btn="<?= e($label) ?>"
                    data-modal-variant="<?= e($variant) ?>">
                <?= csrf_field() ?><input type="hidden" name="action" value="<?= e($act) ?>"><input type="hidden" name="match_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return" value="<?= e($ret) ?>">
                <button class="btn btn-sm <?= e($cls) ?>" type="submit"><i class="bi <?= e($ic) ?> me-1"></i><?= e($label) ?></button>
              </form>
            <?php endforeach; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-5">Tidak ada rekomendasi pada filter ini.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="small text-muted mt-3"><?= number_format($total, 0, ',', '.') ?> rekomendasi.</div>
<?php render_pagination($page, $pages, $keep, 'admin/matches.php'); ?>
<?php render_admin_end();
