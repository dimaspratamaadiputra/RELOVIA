<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/auth.php';

require_guest();

$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $old = $_POST;

    if (!empty($_POST['hp_ref'])) {
        $errors['form'] = 'Pendaftaran tidak dapat diproses.';
    } else {
        try {
            if (register_ip_blocked()) {
                $errors['form'] = 'Terlalu banyak pendaftaran dari jaringan ini. Coba lagi satu jam lagi.';
            } else {
                [$data, $errors] = validate_registration($_POST);
                if (!$errors) {
                    $res = register_user($data, (string)$_POST['password']);
                    if ($res['ok']) {
                        login_session_start($res['id']);
                        flash('success', 'Akun berhasil dibuat. Selamat datang di ' . APP_NAME . '!');
                        redirect(url('account/profile.php'));
                    }
                    $errors = $res['errors'];
                }
            }
        } catch (PDOException $e) {
            error_log('register: ' . $e->getMessage());
            $errors['form'] = 'Pendaftaran gagal karena masalah database.'
                . (APP_ENV === 'development' ? ' Detail: ' . $e->getMessage() : '');
        }
    }
    if ($errors && !isset($errors['form'])) {
        $errors['form'] = 'Pendaftaran belum berhasil. Periksa isian yang ditandai merah.';
    }
}

render_auth_start('Daftar Akun', 'Buat akun baru', 'Gratis dan hanya butuh satu menit.');
?>
<?php if (isset($errors['form'])): ?>
  <div class="alert alert-danger"><?= e($errors['form']) ?></div>
<?php endif; ?>

<form method="post" action="<?= e(url('auth/register.php')) ?>" novalidate class="form-modern" autocomplete="on">
  <?= csrf_field() ?>
  <div class="d-none" aria-hidden="true"><label>Kosongkan <input type="text" name="hp_ref" tabindex="-1" autocomplete="off"></label></div>

  <div class="mb-3">
    <label class="form-label" for="name">Nama lengkap</label>
    <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" value="<?= old($old, 'name') ?>" maxlength="100" required autocomplete="name">
    <?= field_error($errors, 'name') ?>
  </div>
  <div class="mb-3">
    <label class="form-label" for="email">Email</label>
    <input class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="email" type="email" name="email" value="<?= old($old, 'email') ?>" maxlength="150" required autocomplete="email">
    <?= field_error($errors, 'email') ?>
  </div>
  <div class="row g-3 mb-3">
    <div class="col-sm-6">
      <label class="form-label" for="campus_id">NIM / NIP <span class="text-muted fw-normal">(opsional)</span></label>
      <input class="form-control<?= isset($errors['campus_id']) ? ' is-invalid' : '' ?>" id="campus_id" name="campus_id" value="<?= old($old, 'campus_id') ?>" maxlength="30">
      <?= field_error($errors, 'campus_id') ?>
    </div>
    <div class="col-sm-6">
      <label class="form-label" for="phone">No. telepon <span class="text-muted fw-normal">(opsional)</span></label>
      <input class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" id="phone" type="tel" name="phone" value="<?= old($old, 'phone') ?>" maxlength="20" autocomplete="tel">
      <?= field_error($errors, 'phone') ?>
    </div>
  </div>
  <div class="mb-3">
    <label class="form-label" for="password">Password</label>
    <div class="input-group">
      <input class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" id="password" type="password" name="password" minlength="<?= PASSWORD_MIN_LEN ?>" maxlength="72" required autocomplete="new-password" data-pw-meter="#pwMeter">
      <button class="btn btn-toggle-pw" type="button" data-toggle-password="#password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
    </div>
    <div class="pw-meter" id="pwMeter" aria-hidden="true"><span></span></div>
    <div class="form-text">Minimal <?= PASSWORD_MIN_LEN ?> karakter, kombinasi huruf dan angka.</div>
    <?= field_error($errors, 'password') ?>
  </div>
  <div class="mb-3">
    <label class="form-label" for="password_confirm">Ulangi password</label>
    <input class="form-control<?= isset($errors['password_confirm']) ? ' is-invalid' : '' ?>" id="password_confirm" type="password" name="password_confirm" maxlength="72" required autocomplete="new-password">
    <?= field_error($errors, 'password_confirm') ?>
  </div>
  <div class="form-check mb-4">
    <input class="form-check-input<?= isset($errors['agree']) ? ' is-invalid' : '' ?>" type="checkbox" id="agree" name="agree" value="1" <?= !empty($old['agree']) ? 'checked' : '' ?>>
    <label class="form-check-label small" for="agree">Saya menyetujui ketentuan penggunaan dan kebijakan privasi <?= e(APP_NAME) ?>.</label>
    <?= field_error($errors, 'agree') ?>
  </div>
  <button class="btn btn-glow btn-lg w-100" type="submit">Daftar Sekarang</button>
</form>
<p class="auth-foot">Sudah punya akun? <a href="<?= e(url('auth/login.php')) ?>">Masuk</a></p>
<?php render_auth_end();
