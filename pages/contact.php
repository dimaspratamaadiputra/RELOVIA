<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/reports.php';

require_login();
$uid  = (int)current_user_id();
$type = valid_type($_GET['type'] ?? null);
$id   = (int)($_GET['id'] ?? 0);
$r    = $type ? get_report($type, $id) : null;
if (!$r || ($r['status'] === 'closed' && !can_manage_report($r))) abort_http(404, 'Laporan tidak ditemukan.');

$detail = url("item.php?type=$type&id=$id");
if (is_report_owner($r)) { flash('info', 'Ini laporan Anda sendiri.'); redirect($detail); }
if (in_array($r['status'], ['reunited', 'closed'], true) && !is_admin()) {
    flash('warning', 'Laporan ini sudah selesai atau ditutup, kontak tidak lagi dibuka.');
    redirect($detail);
}
if (contact_views_blocked($uid)) {
    flash('danger', 'Anda terlalu sering membuka kontak pelapor. Coba lagi satu jam lagi.');
    redirect($detail);
}
$number = report_wa_number($type, $id);
if ($number === null) { flash('warning', 'Pelapor belum mencantumkan nomor WhatsApp yang valid.'); redirect($detail); }

log_activity($uid, 'contact_reporter', "Membuka kontak laporan #$id ($type)");
if ($r['user_id']) {
    notify_user((int)$r['user_id'], 'report', 'Seseorang membuka kontak WhatsApp Anda',
        'Ada pengguna yang membuka kontak untuk laporan "' . mb_substr($r['title'], 0, 60) . '". Verifikasi dengan menanyakan ciri yang tidak tertulis di laporan.',
        "item.php?type=$type&id=$id", "contact:$type:$id:$uid:" . date('Ymd'));
}

$isLost  = $type === 'lost';
$message = 'Halo ' . first_name($r['reporter_name']) . ', saya ' . first_name(auth_user()['name'])
         . ' dari ' . APP_NAME . '. Saya melihat laporan ' . report_label($type) . ' "' . $r['title'] . '"'
         . ($isLost ? '. Saya mungkin mengetahui keberadaan barang tersebut.' : '. Barang tersebut mungkin milik saya.')
         . ' Boleh kita bicara?';
$waUrl = 'https://wa.me/' . $number . '?text=' . rawurlencode($message);

render_header('Hubungi Pelapor', ['active' => 'browse']);
?>
<section class="section">
  <div class="container">
    <div class="contact-card mx-auto">
      <div class="contact-ico"><i class="bi bi-whatsapp"></i></div>
      <h1 class="h4 fw-bold mb-1">Hubungi <?= e(first_name($r['reporter_name'])) ?></h1>
      <p class="text-muted mb-4">tentang laporan <strong><?= e($r['title']) ?></strong> (<?= e(type_label($type)) ?>)</p>

      <a class="btn btn-wa btn-lg w-100 mb-3" href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-whatsapp me-2"></i>Buka WhatsApp</a>

      <div class="notice text-start">
        <i class="bi bi-shield-check"></i>
        <div>
          <strong>Demi keamanan:</strong>
          <ul class="mb-0 ps-3 mt-1">
            <li>Minta pelapor menyebutkan ciri barang yang tidak tertulis di laporan.</li>
            <li>Bertemu di tempat ramai di area kampus, mis. pos satpam.</li>
            <li>Jangan transfer uang atau membagikan data pribadi sensitif.</li>
          </ul>
        </div>
      </div>
      <a class="btn btn-outline-navy mt-3" href="<?= e($detail) ?>"><i class="bi bi-arrow-left me-1"></i>Kembali ke laporan</a>
    </div>
  </div>
</section>
<?php render_footer();
