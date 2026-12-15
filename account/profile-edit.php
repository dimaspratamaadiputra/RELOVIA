<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$u   = auth_user();
$uid = (int)$u['id'];
$errors = [];
$old = $u;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = (string)($_POST['action'] ?? 'save');

    if ($action === 'remove_avatar') {
        if (!empty($u['avatar'])) {
            set_avatar($uid, null);
            flash('success', 'Foto profil dihapus.');
        }
        redirect(url('account/profile-edit.php'));
    }

    $old = array_merge($u, $_POST);
    [$data, $errors] = validate_profile_fields($_POST);

    $newAvatar = null;
    $hasFile = isset($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($hasFile) {
        $up = save_avatar_upload($_FILES['avatar']);
        if ($up['ok']) $newAvatar = $up['filename']; else $errors['avatar'] = $up['error'];
    }

    if (!$errors) {
        update_profile($uid, $data);
        if ($newAvatar) set_avatar($uid, $newAvatar);
        flash('success', 'Profil berhasil diperbarui.');
        redirect(url('account/profile-edit.php'));
    }
    if ($newAvatar) delete_avatar_file($newAvatar);
}

render_account_start('Edit Profil', 'edit');
?>
<div class="panel mb-4">
  <div class="panel-head"><h2>Foto Profil</h2></div>
  <div class="d-flex align-items-center gap-4 flex-wrap">
    <?= avatar_html($u, 96, 'avatar-ring') ?>
    <div class="flex-grow-1">
      <p class="text-muted small mb-2">JPG, PNG, atau WEBP &middot; maks. 2 MB &middot; akan dipotong persegi otomatis.</p>
      <?php if (avatar_url($u)): ?>
        <form method="post" action="<?= e(url('account/profile-edit.php')) ?>" class="d-inline" data-confirm="Hapus foto profil?">
          <?= csrf_field() ?><input type="hidden" name="action" value="remove_avatar">
          <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bi bi-trash me-1"></i>Hapus foto</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<form method="post" action="<?= e(url('account/profile-edit.php')) ?>" enctype="multipart/form-data" novalidate class="panel form-modern">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <div class="panel-head"><h2>Data Profil</h2></div>

  <div class="mb-3">
    <label class="form-label" for="avatar">Ganti foto</label>
    <input class="form-control<?= isset($errors['avatar']) ? ' is-invalid' : '' ?>" id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-avatar-input="#avatarPreview" data-max-bytes="<?= UPLOAD_MAX_BYTES ?>">
    <?= field_error($errors, 'avatar') ?>
    <div class="avatar-preview d-none mt-2" id="avatarPreview"><img alt="Pratinjau foto baru"><span class="small text-muted ms-2">Pratinjau</span></div>
  </div>
  <div class="mb-3">
    <label class="form-label" for="name">Nama lengkap</label>
    <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" value="<?= old($old, 'name') ?>" maxlength="100" required>
    <?= field_error($errors, 'name') ?>
  </div>
  <div class="mb-3">
    <label class="form-label" for="email">Email</label>
    <input class="form-control" id="email" value="<?= e($u['email']) ?>" disabled>
    <div class="form-text">Email tidak dapat diubah dari sini.</div>
  </div>
  <div class="row g-3 mb-4">
    <div class="col-sm-6">
      <label class="form-label" for="campus_id">NIM / NIP</label>
      <input class="form-control<?= isset($errors['campus_id']) ? ' is-invalid' : '' ?>" id="campus_id" name="campus_id" value="<?= old($old, 'campus_id') ?>" maxlength="30">
      <?= field_error($errors, 'campus_id') ?>
    </div>
    <div class="col-sm-6">
      <label class="form-label" for="phone">No. telepon</label>
      <input class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" id="phone" type="tel" name="phone" value="<?= old($old, 'phone') ?>" maxlength="20">
      <?= field_error($errors, 'phone') ?>
    </div>
  </div>
  <button class="btn btn-glow" type="submit"><i class="bi bi-check2 me-1"></i>Simpan Perubahan</button>
</form>
<?php render_account_end();
