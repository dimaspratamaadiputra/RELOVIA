<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$u = auth_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $errors = change_password(
        (int)$u['id'],
        (string)($_POST['current'] ?? ''),
        (string)($_POST['new'] ?? ''),
        (string)($_POST['confirm'] ?? '')
    );
    if (!$errors) {
        session_regenerate_id(true);
        flash('success', 'Password berhasil diubah.');
        redirect(url('account/profile-security.php'));
    }
}

render_account_start('Keamanan Akun', 'security');
?>
<form method="post" action="<?= e(url('account/profile-security.php')) ?>" novalidate class="panel form-modern">
  <?= csrf_field() ?>
  <div class="panel-head"><h2>Ubah Password</h2></div>
  <div class="mb-3">
    <label class="form-label" for="current">Password saat ini</label>
    <input class="form-control<?= isset($errors['current']) ? ' is-invalid' : '' ?>" id="current" type="password" name="current" maxlength="1000" required autocomplete="current-password">
    <?= field_error($errors, 'current') ?>
  </div>
  <div class="mb-3">
    <label class="form-label" for="new">Password baru</label>
    <div class="input-group">
      <input class="form-control<?= isset($errors['new']) ? ' is-invalid' : '' ?>" id="new" type="password" name="new" maxlength="72" required autocomplete="new-password" data-pw-meter="#pwMeter">
      <button class="btn btn-toggle-pw" type="button" data-toggle-password="#new" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
    </div>
    <div class="pw-meter" id="pwMeter" aria-hidden="true"><span></span></div>
    <div class="form-text">Minimal <?= PASSWORD_MIN_LEN ?> karakter, kombinasi huruf dan angka.</div>
    <?= field_error($errors, 'new') ?>
  </div>
  <div class="mb-4">
    <label class="form-label" for="confirm">Ulangi password baru</label>
    <input class="form-control<?= isset($errors['confirm']) ? ' is-invalid' : '' ?>" id="confirm" type="password" name="confirm" maxlength="72" required autocomplete="new-password">
    <?= field_error($errors, 'confirm') ?>
  </div>
  <button class="btn btn-glow" type="submit"><i class="bi bi-key me-1"></i>Perbarui Password</button>
</form>
<?php render_account_end();
