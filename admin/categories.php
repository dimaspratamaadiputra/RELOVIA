<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/admin_layout.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'save') {
        $id = (int)($_POST['category_id'] ?? 0);
        $res = admin_save_category(
            $id > 0 ? $id : null,
            (string)($_POST['name'] ?? ''),
            (string)($_POST['slug'] ?? ''),
            (string)($_POST['icon'] ?? '')
        );
    } elseif ($action === 'delete') {
        $res = admin_delete_category((int)($_POST['category_id'] ?? 0));
    } else {
        $res = ['ok' => false, 'message' => 'Aksi tidak dikenal.'];
    }
    flash($res['ok'] ? 'success' : 'danger', $res['message']);
    redirect(url('admin/categories.php'));
}

$cats = admin_list_categories();
$totalReports = array_sum(array_map(fn($c) => (int)$c['lost_count'] + (int)$c['found_count'], $cats));

render_admin_start('Manajemen Kategori', 'categories', ['subtitle' => 'Kelola kategori barang hilang & ditemukan']);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div class="d-flex flex-wrap gap-3">
    <div class="mini-stat py-2 px-3">
      <span class="mini-stat-ico kpi-ico blue"><i class="bi bi-tags-fill"></i></span>
      <div><div class="fw-bold fs-5 lh-1"><?= count($cats) ?></div><div class="xsmall text-muted">Total Kategori</div></div>
    </div>
    <div class="mini-stat py-2 px-3">
      <span class="mini-stat-ico kpi-ico cyan"><i class="bi bi-collection"></i></span>
      <div><div class="fw-bold fs-5 lh-1"><?= number_format($totalReports, 0, ',', '.') ?></div><div class="xsmall text-muted">Total Laporan Terkait</div></div>
    </div>
  </div>
  <button class="btn btn-glow" type="button" data-cat-open="create">
    <i class="bi bi-plus-lg me-1"></i>Tambah Kategori
  </button>
</div>

<div class="panel p-0 overflow-hidden">
  <div class="table-responsive">
    <table class="table table-modern align-middle mb-0">
      <thead>
        <tr>
          <th>Kategori</th>
          <th>Slug</th>
          <th class="text-center">Hilang</th>
          <th class="text-center">Ditemukan</th>
          <th class="text-center">Total</th>
          <th>Dibuat</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($cats as $c):
          $lc = (int)$c['lost_count'];
          $fc = (int)$c['found_count'];
          $tot = $lc + $fc;
      ?>
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <span class="fs-4"><?= e($c['icon'] ?: '📦') ?></span>
              <span class="fw-bold"><?= e($c['name']) ?></span>
            </div>
          </td>
          <td><code><?= e($c['slug']) ?></code></td>
          <td class="text-center"><span class="badge-soft lost"><?= $lc ?></span></td>
          <td class="text-center"><span class="badge-soft found"><?= $fc ?></span></td>
          <td class="text-center fw-bold"><?= $tot ?></td>
          <td class="small text-muted text-nowrap"><?= e(format_date_id($c['created_at'])) ?></td>
          <td class="text-end text-nowrap">
            <button class="btn btn-sm btn-outline-navy" type="button" title="Edit kategori"
                    data-cat-open="edit"
                    data-id="<?= (int)$c['id'] ?>"
                    data-name="<?= e($c['name']) ?>"
                    data-slug="<?= e($c['slug']) ?>"
                    data-icon="<?= e($c['icon'] ?: '📦') ?>">
              <i class="bi bi-pencil-square me-1"></i>Edit
            </button>
            <form method="post" action="<?= e(url('admin/categories.php')) ?>" class="d-inline"
                  data-modal-confirm="Hapus kategori &quot;<?= e($c['name']) ?>&quot;?<?= $tot > 0 ? ' Catatan: kategori yang masih dipakai laporan tidak akan dihapus.' : '' ?>"
                  data-modal-title="Hapus Kategori"
                  data-modal-btn="Hapus"
                  data-modal-variant="danger">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="category_id" value="<?= (int)$c['id'] ?>">
              <button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus kategori" <?= $tot > 0 ? 'disabled' : '' ?>>
                <i class="bi bi-trash"></i>
              </button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$cats): ?>
        <tr><td colspan="7" class="text-center text-muted py-5">Belum ada kategori.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content admin-modal border-0 shadow-lg" method="post" action="<?= e(url('admin/categories.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="category_id" id="catId" value="">
      <div class="modal-header border-0 pb-0">
        <div class="d-flex align-items-center gap-3">
          <span class="modal-ico-badge"><i class="bi bi-tags-fill"></i></span>
          <h5 class="modal-title fw-bold mb-0" id="categoryModalTitle">Tambah Kategori</h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body pt-3">
        <div class="mb-3">
          <label class="form-label fw-bold small" for="catName">Nama Kategori</label>
          <input class="form-control" type="text" id="catName" name="name" required minlength="2" maxlength="80" placeholder="Contoh: Peralatan Olahraga">
        </div>
        <div class="mb-3">
          <label class="form-label fw-bold small" for="catSlug">Slug URL</label>
          <input class="form-control" type="text" id="catSlug" name="slug" required maxlength="90" pattern="[a-z0-9\-]+" placeholder="peralatan-olahraga">
          <div class="form-text">Huruf kecil, angka, dan tanda hubung. Terisi otomatis dari nama.</div>
        </div>
        <div>
          <label class="form-label fw-bold small" for="catIcon">Ikon Emoji</label>
          <input class="form-control mb-2" type="text" id="catIcon" name="icon" maxlength="10" value="📦">
          <div class="emoji-pick" aria-label="Pilihan ikon cepat">
            <?php foreach (['📱','👜','🪪','🔑','🧥','📚','🏍️','📦','🎧','⌚','💳','☂️','💻','⚽'] as $em): ?>
              <button type="button" data-emoji-pick="<?= e($em) ?>"><?= e($em) ?></button>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="modal-footer border-0 pt-1">
        <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-glow fw-semibold" id="catSubmitBtn">Simpan</button>
      </div>
    </form>
  </div>
</div>

<?php render_admin_end();
