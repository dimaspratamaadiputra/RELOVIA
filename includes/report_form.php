<?php
declare(strict_types=1);

function render_report_form(string $type, array $v, array $errors, array $opts): void
{
    $isLost   = $type === 'lost';
    $edit     = ($opts['mode'] ?? 'create') === 'edit';
    $cats     = db()->query('SELECT id, name, icon FROM categories ORDER BY id')->fetchAll();
    $places   = get_locations(40);
    $today    = date('Y-m-d');
    $minDate  = date('Y-m-d', strtotime('-' . REPORT_MAX_AGE_DAYS . ' days'));
    $heading  = ($edit ? 'Edit Laporan ' : 'Lapor ') . ($isLost ? 'Barang Hilang' : 'Barang Ditemukan');
    $maxMb    = (int)(REPORT_PHOTO_MAX_BYTES / 1048576);
    $val      = fn(string $k): string => e((string)($v[$k] ?? ''));
    $inv      = fn(string $k): string => isset($errors[$k]) ? ' is-invalid' : '';
    ?>
<section class="page-hero">
  <div class="container">
    <nav class="crumb mb-2"><a class="text-info" href="<?= e(url($edit ? 'account/my-reports.php' : 'index.php')) ?>"><?= $edit ? 'Laporan Saya' : 'Beranda' ?></a> <span class="mx-1">/</span> <?= e($heading) ?></nav>
    <h1><?= e($heading) ?></h1>
    <p><?= $isLost ? 'Semakin lengkap ciri barang, semakin besar peluang barang Anda ditemukan.' : 'Terima kasih sudah peduli. Jelaskan barang tanpa membuka ciri yang hanya diketahui pemiliknya.' ?></p>
  </div>
</section>

<section class="section pt-4 pb-5">
  <div class="container">
    <?php if (isset($errors['form'])): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($errors['form']) ?></div><?php endif; ?>
    <?php if ($errors && !isset($errors['form'])): ?><div class="alert alert-warning"><i class="bi bi-exclamation-circle-fill me-2"></i>Periksa kembali isian yang ditandai merah.</div><?php endif; ?>

    <div class="row g-4">
      <div class="col-lg-8">
        <form method="post" action="<?= e($opts['action']) ?>" enctype="multipart/form-data" novalidate class="panel form-modern" id="reportForm">
          <?= csrf_field() ?>
          <input type="hidden" name="type" value="<?= e($type) ?>">
          <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$opts['id'] ?>"><?php endif; ?>

          <div class="form-section"><span class="fs-no">1</span><h2>Tentang barang</h2></div>
          <div class="row g-3 mb-3">
            <div class="col-md-8">
              <label class="form-label" for="title">Nama barang</label>
              <input class="form-control<?= $inv('title') ?>" id="title" name="title" value="<?= $val('title') ?>" maxlength="150" required placeholder="<?= $isLost ? 'mis. Dompet kulit cokelat' : 'mis. Kunci motor dengan gantungan kucing' ?>">
              <?= field_error($errors, 'title') ?>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="category_id">Kategori</label>
              <select class="form-select<?= $inv('category_id') ?>" id="category_id" name="category_id" required>
                <option value="">Pilih…</option>
                <?php foreach ($cats as $c): ?>
                  <option value="<?= (int)$c['id'] ?>" <?= (int)($v['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['icon'] . ' ' . $c['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <?= field_error($errors, 'category_id') ?>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="description">Deskripsi</label>
            <textarea class="form-control<?= $inv('description') ?>" id="description" name="description" rows="5" maxlength="2000" required data-counter="#descCount" placeholder="Ciri khusus, kondisi, isi barang, stiker/goresan, dll."><?= $val('description') ?></textarea>
            <div class="d-flex justify-content-between"><div><?= field_error($errors, 'description') ?></div><div class="form-text"><span id="descCount">0</span>/2000</div></div>
          </div>
          <div class="row g-3 mb-4">
            <div class="col-sm-6">
              <label class="form-label" for="color">Warna <span class="text-muted fw-normal">(opsional)</span></label>
              <input class="form-control<?= $inv('color') ?>" id="color" name="color" value="<?= $val('color') ?>" maxlength="40">
              <?= field_error($errors, 'color') ?>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="brand">Merek <span class="text-muted fw-normal">(opsional)</span></label>
              <input class="form-control<?= $inv('brand') ?>" id="brand" name="brand" value="<?= $val('brand') ?>" maxlength="80">
              <?= field_error($errors, 'brand') ?>
            </div>
          </div>

          <div class="form-section"><span class="fs-no">2</span><h2><?= $isLost ? 'Kapan & di mana hilang' : 'Kapan & di mana ditemukan' ?></h2></div>
          <div class="mb-3">
            <label class="form-label" for="location"><?= $isLost ? 'Lokasi kehilangan' : 'Lokasi ditemukan' ?></label>
            <input class="form-control<?= $inv('location') ?>" id="location" name="location" value="<?= $val('location') ?>" maxlength="150" required list="placeList" placeholder="mis. Kantin Pusat, Gedung Teknik Lt. 2">
            <datalist id="placeList"><?php foreach ($places as $pl): ?><option value="<?= e($pl) ?>"><?php endforeach; ?></datalist>
            <?= field_error($errors, 'location') ?>
          </div>
          <div class="row g-3 mb-4">
            <div class="col-sm-6">
              <label class="form-label" for="date"><?= $isLost ? 'Tanggal kehilangan' : 'Tanggal ditemukan' ?></label>
              <input class="form-control<?= $inv('date') ?>" id="date" type="date" name="date" value="<?= $val('date') ?>" min="<?= e($minDate) ?>" max="<?= e($today) ?>" required>
              <?= field_error($errors, 'date') ?>
            </div>
            <?php if ($isLost): ?>
              <div class="col-sm-6">
                <label class="form-label" for="time">Perkiraan jam <span class="text-muted fw-normal">(opsional)</span></label>
                <input class="form-control<?= $inv('time') ?>" id="time" type="time" name="time" value="<?= $val('time') ?>">
                <?= field_error($errors, 'time') ?>
              </div>
            <?php else: ?>
              <div class="col-sm-6">
                <label class="form-label" for="storage_location">Barang disimpan di <span class="text-muted fw-normal">(opsional)</span></label>
                <input class="form-control<?= $inv('storage_location') ?>" id="storage_location" name="storage_location" value="<?= $val('storage_location') ?>" maxlength="150" placeholder="mis. Pos Satpam Rektorat">
                <?= field_error($errors, 'storage_location') ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="form-section"><span class="fs-no">3</span><h2>Foto barang</h2></div>
          <div class="mb-4">
            <?php if (!empty($opts['image_url'])): ?>
              <div class="d-flex align-items-center gap-3 mb-3 flex-wrap">
                <img class="photo-current" src="<?= e($opts['image_url']) ?>" alt="Foto saat ini">
                <div class="form-check"><input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo" value="1" <?= !empty($v['remove_photo']) ? 'checked' : '' ?>><label class="form-check-label" for="remove_photo">Hapus foto ini</label></div>
              </div>
            <?php endif; ?>
            <label class="form-label" for="photo"><?= !empty($opts['image_url']) ? 'Ganti foto' : 'Unggah foto' ?> <span class="text-muted fw-normal">(opsional)</span></label>
            <input class="form-control<?= $inv('photo') ?>" id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-avatar-input="#photoPreview" data-max-bytes="<?= REPORT_PHOTO_MAX_BYTES ?>">
            <?= field_error($errors, 'photo') ?>
            <div class="form-text">JPG, PNG, atau WEBP &middot; maks. <?= $maxMb ?> MB &middot; otomatis diperkecil dan dibersihkan dari metadata.</div>
            <div class="avatar-preview photo-preview d-none mt-3" id="photoPreview"><img alt="Pratinjau foto"><span class="small text-muted ms-2">Pratinjau</span></div>
          </div>

          <div class="form-section"><span class="fs-no">4</span><h2><?= $isLost ? 'Kontak pelapor' : 'Kontak penemu' ?></h2></div>
          <div class="row g-3 mb-2">
            <div class="col-sm-6">
              <label class="form-label" for="contact_name">Nama kontak</label>
              <input class="form-control<?= $inv('contact_name') ?>" id="contact_name" name="contact_name" value="<?= $val('contact_name') ?>" maxlength="100" required>
              <?= field_error($errors, 'contact_name') ?>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="contact_phone">Nomor WhatsApp</label>
              <div class="input-group">
                <span class="input-group-text input-wa"><i class="bi bi-whatsapp"></i></span>
                <input class="form-control<?= $inv('contact_phone') ?>" id="contact_phone" type="tel" name="contact_phone" value="<?= $val('contact_phone') ?>" maxlength="20" required placeholder="0812 3456 7890" inputmode="tel" style="border-left:0;border-radius:0 12px 12px 0">
              </div>
              <?= field_error($errors, 'contact_phone') ?>
            </div>
          </div>
          <div class="notice mb-4"><i class="bi bi-shield-lock"></i><div>Nomor Anda <strong>tidak ditampilkan</strong> di halaman publik. Hanya pengguna yang sudah masuk yang dapat membuka tombol WhatsApp, dan setiap pembukaan tercatat.</div></div>

          <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-glow btn-lg" type="submit"><i class="bi bi-check2-circle me-2"></i><?= $edit ? 'Simpan Perubahan' : 'Kirim Laporan' ?></button>
            <a class="btn btn-outline-navy btn-lg" href="<?= e(url($edit ? 'account/my-reports.php' : 'index.php')) ?>">Batal</a>
          </div>
        </form>
      </div>

      <aside class="col-lg-4">
        <div class="panel tips-panel">
          <h2 class="h6 fw-bold mb-3"><i class="bi bi-lightbulb me-2 text-info"></i>Tips laporan yang baik</h2>
          <ul class="tips-list">
            <?php if ($isLost): ?>
              <li>Sebutkan ciri unik: stiker, goresan, isi dompet/tas.</li>
              <li>Tulis lokasi terakhir yang Anda yakini dan perkiraan jamnya.</li>
              <li>Unggah foto yang mirip bila tidak punya foto asli.</li>
              <li>Perbarui status menjadi COMPLETED bila barang sudah kembali.</li>
            <?php else: ?>
              <li>Jangan menyebut seluruh ciri; sisakan satu ciri untuk verifikasi pemilik.</li>
              <li>Cantumkan di mana barang sekarang disimpan.</li>
              <li>Foto jelas dari beberapa sisi membantu pemilik mengenali.</li>
              <li>Ubah status menjadi COMPLETED setelah barang diserahkan.</li>
            <?php endif; ?>
          </ul>
        </div>
        <?php if (!empty($opts['notice'])): ?>
          <div class="notice mt-3"><i class="bi bi-info-circle"></i><div><?= e($opts['notice']) ?></div></div>
        <?php endif; ?>
      </aside>
    </div>
  </div>
</section>
<?php
}

function report_form_defaults(array $user): array
{
    return [
        'contact_name'  => $user['name'] ?? '',
        'contact_phone' => !empty($user['phone']) ? (wa_normalize($user['phone']) ? phone_display(wa_normalize($user['phone'])) : '') : '',
        'date'          => date('Y-m-d'),
    ];
}

function handle_report_create(string $type): array
{
    csrf_require();
    $uid = (int)current_user_id();
    $v = $_POST;

    if (report_create_blocked($uid)) {
        return [$v, ['form' => 'Anda sudah membuat ' . REPORTS_PER_HOUR . ' laporan dalam satu jam terakhir. Coba lagi nanti.']];
    }
    [$data, $errors] = validate_report_input($type, $_POST);

    $image = null;
    if (isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = save_report_photo($_FILES['photo'], $type);
        if ($up['ok']) $image = $up['filename']; else $errors['photo'] = $up['error'];
    }
    if ($errors) {
        delete_report_photo($type, $image);
        return [$v, $errors];
    }
    $id = create_report($type, $uid, $data, $image);
    try {
        report_event_created($type, $id, $uid, $data['title'], (string)(auth_user()['name'] ?? ''));
    } catch (Throwable $e) {
        error_log('report_event_created: ' . $e->getMessage());
    }
    flash('success', 'Laporan berhasil dikirim dan tampil di daftar terbaru.');
    redirect(url("item.php?type=$type&id=$id"));
    return [$v, []];
}
