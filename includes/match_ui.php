<?php
declare(strict_types=1);
require_once __DIR__ . '/matching.php';

function render_match_card(array $m, array $opts = []): void
{
    $img   = item_image_url(['image' => $m['c_image'], 'type' => $m['c_type']]);
    $score = (float)$m['similarity_score'];
    [$sLabel, $sClass] = status_info($m['c_type'], $m['c_status']);
    $href  = url('item.php?type=' . $m['c_type'] . '&id=' . (int)$m['c_id']);
    $ret   = (string)($opts['return'] ?? 'account/matches.php');
    $d     = $m['detail'];
    $parts = ['title' => 'Nama', 'category' => 'Kategori', 'description' => 'Deskripsi', 'location' => 'Lokasi', 'date' => 'Tanggal'];
    $mine  = !empty($m['c_user_id']) && (int)$m['c_user_id'] === (int)current_user_id();
    $canWa = $m['has_wa'] && in_array($m['c_status'], ['open', 'matched'], true) && !$mine;
    ?>
<div class="match-card match-<?= e($m['level']) ?>">
  <div class="match-top">
    <a class="match-thumb grad-<?= gradient_index($m['c_category']) ?>" href="<?= e($href) ?>">
      <?php if ($img): ?><img src="<?= e($img) ?>" alt="" loading="lazy"><?php else: ?><span><?= e($m['c_icon'] ?: '📦') ?></span><?php endif; ?>
    </a>
    <div class="match-info">
      <?php if (!empty($opts['show_mine'])): ?>
        <div class="match-for">Untuk laporan Anda: <a href="<?= e(url('item.php?type=' . $m['my_type'] . '&id=' . (int)$m['my_id'])) ?>"><?= e(excerpt($m['my_title'], 40)) ?></a></div>
      <?php endif; ?>
      <a class="match-title" href="<?= e($href) ?>"><?= e($m['c_title']) ?></a>
      <div class="match-sub">
        <span class="badge-soft <?= e($m['c_type']) ?>"><?= e(type_label($m['c_type'])) ?></span>
        <span class="badge-soft status-<?= e($sClass) ?>"><?= e($sLabel) ?></span>
        <?php if ($m['match_status'] === 'confirmed'): ?><span class="badge-soft status-warn"><i class="bi bi-patch-check"></i>Dikonfirmasi admin</span><?php endif; ?>
      </div>
      <div class="match-meta"><i class="bi bi-geo-alt"></i><?= e(excerpt($m['c_location'], 36)) ?> &middot; <i class="bi bi-calendar-event"></i><?= e(format_date_id($m['c_date'])) ?></div>
    </div>
    <div class="score-ring" style="--p:<?= (int)round($score) ?>" role="img" aria-label="Kemiripan <?= (int)round($score) ?> persen">
      <span><?= (int)round($score) ?><small>%</small></span>
    </div>
  </div>

  <div class="match-label-row"><span class="match-chip-label"><i class="bi bi-stars"></i><?= e($m['label']) ?></span></div>
  <div class="score-parts">
    <?php foreach ($parts as $k => $label): $max = MATCH_WEIGHTS[$k]; $pts = (float)($d[$k] ?? 0); ?>
      <div class="sp" title="<?= e($label) ?>: <?= e((string)$pts) ?> dari <?= (int)$max ?> poin">
        <span class="sp-l"><?= e($label) ?></span>
        <span class="sp-bar"><i style="width:<?= (int)round($pts / $max * 100) ?>%"></i></span>
        <span class="sp-v"><?= e(rtrim(rtrim(number_format($pts, 1, ',', ''), '0'), ',')) ?>/<?= (int)$max ?></span>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="match-actions">
    <a class="btn btn-sm btn-outline-navy" href="<?= e($href) ?>"><i class="bi bi-eye me-1"></i>Lihat laporan</a>
    <?php if ($canWa): ?>
      <a class="btn btn-sm btn-wa" href="<?= e(url('pages/contact.php?type=' . $m['c_type'] . '&id=' . (int)$m['c_id'])) ?>"><i class="bi bi-whatsapp me-1"></i>Hubungi</a>
    <?php endif; ?>
    <?php if (current_user_id() && ($m['match_status'] === 'pending' || is_admin())): ?>
      <form method="post" action="<?= e(url('pages/match-action.php')) ?>" class="d-inline" data-confirm="Sembunyikan rekomendasi ini? Anda tidak akan menerimanya lagi.">
        <?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="match_id" value="<?= (int)$m['match_id'] ?>"><input type="hidden" name="return" value="<?= e($ret) ?>">
        <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-hand-thumbs-down me-1"></i>Bukan ini</button>
      </form>
    <?php endif; ?>
    <?php if (is_admin() && $m['match_status'] === 'pending'): ?>
      <form method="post" action="<?= e(url('pages/match-action.php')) ?>" class="d-inline" data-confirm="Tandai kedua laporan sebagai MATCHED?">
        <?= csrf_field() ?><input type="hidden" name="action" value="confirm"><input type="hidden" name="match_id" value="<?= (int)$m['match_id'] ?>"><input type="hidden" name="return" value="<?= e($ret) ?>">
        <button class="btn btn-sm btn-glow" type="submit"><i class="bi bi-check2-circle me-1"></i>Konfirmasi</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php
}

function render_match_disclaimer(): void
{
    ?>
<div class="notice match-disclaimer"><i class="bi bi-info-circle"></i>
  <div><strong>Hanya rekomendasi, bukan bukti kepemilikan.</strong> Skor dihitung otomatis dari kemiripan nama, kategori, deskripsi, lokasi, dan tanggal laporan.
  Selalu verifikasi dengan menanyakan ciri yang tidak tertulis di laporan sebelum menyerahkan atau mengambil barang.</div>
</div>
<?php
}
