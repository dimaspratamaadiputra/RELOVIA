<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/match_ui.php';

require_login();
$uid  = (int)current_user_id();
$recs = match_recommendations_for_user($uid, 60);

render_account_start('Rekomendasi Kecocokan', 'matches');
?>
<?php render_match_disclaimer(); ?>
<div class="d-flex justify-content-between align-items-center my-3 flex-wrap gap-2">
  <h2 class="h5 fw-bold mb-0">Barang yang mungkin cocok <span class="count-pill"><?= count($recs) ?></span></h2>
  <span class="small text-muted">Diurutkan dari skor tertinggi</span>
</div>

<?php if ($recs): ?>
  <div class="match-grid">
    <?php foreach ($recs as $m) render_match_card($m, ['return' => 'account/matches.php', 'show_mine' => true]); ?>
  </div>
<?php else: ?>
  <div class="empty-state">
    <div class="empty-icon"><i class="bi bi-stars"></i></div>
    <h3 class="h5 fw-bold">Belum ada rekomendasi</h3>
    <p class="text-muted mb-4">Setiap laporan baru dicocokkan otomatis dengan laporan lawan jenis. Anda akan menerima notifikasi bila ada yang mirip.</p>
    <div class="d-flex gap-2 justify-content-center flex-wrap">
      <a class="btn btn-glow" href="<?= e(url('pages/report-lost.php')) ?>">Lapor Hilang</a>
      <a class="btn btn-outline-navy" href="<?= e(url('pages/report-found.php')) ?>">Lapor Temuan</a>
    </div>
  </div>
<?php endif; ?>
<?php render_account_end();
