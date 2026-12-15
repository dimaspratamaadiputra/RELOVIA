<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
    $uid = current_user_id();
    if ($uid) log_activity($uid, 'logout', 'Keluar dari akun');
    session_reset_state();
    auth_user(true);
    flash('info', 'Anda telah keluar.');
}
redirect(url('index.php'));
