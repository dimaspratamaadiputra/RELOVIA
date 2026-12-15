<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/auth.php';

require_guest();

$next  = safe_next_path($_POST['next'] ?? $_GET['next'] ?? null);
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $email = trim((string)($_POST['email'] ?? ''));
    $res = attempt_login($email, (string)($_POST['password'] ?? ''));
    if ($res['ok']) {
        login_session_start($res['user_id']);
        flash('success', 'Selamat datang kembali, ' . first_name(auth_user()['name'] ?? '') . '!');
        redirect(url($next ?? 'account/profile.php'));
    }
    $error = $res['error'];
}

render_auth_start('Masuk', 'Masuk ke akun Anda', 'Kelola laporan dan pantau barang Anda.');
?>
<?php if ($error !== ''): ?>
  <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= e(url('auth/login.php')) ?>" novalidate class="form-modern">
  <?= csrf_field() ?>
  <?php if ($next): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
  <div class="mb-3">
    <label class="form-label" for="email">Email</label>
    <input class="form-control" id="email" type="email" name="email" value="<?= e($email) ?>" maxlength="150" required autocomplete="email" autofocus>
  </div>
  <div class="mb-4">
    <label class="form-label" for="password">Password</label>
    <div class="input-group">
      <input class="form-control" id="password" type="password" name="password" maxlength="1000" required autocomplete="current-password">
      <button class="btn btn-toggle-pw" type="button" data-toggle-password="#password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
    </div>
  </div>
  <button class="btn btn-glow btn-lg w-100" type="submit">Masuk</button>
</form>
<p class="auth-foot">Belum punya akun? <a href="<?= e(url('auth/register.php')) ?>">Daftar gratis</a></p>
<?php render_auth_end();
