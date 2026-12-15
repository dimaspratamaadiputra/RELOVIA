<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

function send_security_headers(): void
{
    if (FORCE_HTTPS && PHP_SAPI !== 'cli' && !is_https() && !empty($_SERVER['HTTP_HOST'])) {
        $target = 'https://' . $_SERVER['HTTP_HOST'] . ($_SERVER['REQUEST_URI'] ?? '/');
        header('Location: ' . $target, true, 301);
        exit;
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; "
         . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
         . "font-src 'self' https://fonts.gstatic.com; script-src 'self'; "
         . "frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function session_reset_state(bool $destroyOld = true): void
{
    if ($destroyOld) {
        $_SESSION = [];
        session_regenerate_id(true);
    } else {
        session_regenerate_id(false);
        $_SESSION = [];
    }
}

function secure_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;

    session_name(SESSION_NAME);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $fp = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    if (isset($_SESSION['fp']) && !hash_equals((string)$_SESSION['fp'], $fp)) {
        session_reset_state(false);
    }
    $_SESSION['fp'] = $fp;

    if (isset($_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > SESSION_LIFETIME) {
        session_reset_state();
        $_SESSION['fp'] = $fp;
    }
    $_SESSION['last_activity'] = time();

    if (!isset($_SESSION['created_at'])) {
        $_SESSION['created_at'] = time();
    } elseif (time() - (int)$_SESSION['created_at'] > 900) {
        session_regenerate_id(true);
        $_SESSION['created_at'] = time();
    }
}

function login_session_start(int $userId): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    $_SESSION['user_id']    = $userId;
    $_SESSION['created_at'] = time();
    auth_user(true);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_take(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(?string $token): bool
{
    return is_string($token) && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_require(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify($_POST['csrf_token'] ?? null)) {
        abort_http(419, 'Token keamanan tidak valid atau kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

function abort_http(int $code, string $message): void
{
    http_response_code($code);
    if (function_exists('render_error_page')) {
        render_error_page($code, $message);
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
    }
    exit;
}

function auth_user(bool $refresh = false): ?array
{
    static $loaded = false;
    static $user = null;
    if ($refresh) { $loaded = false; $user = null; }
    if ($loaded) return $user;
    $loaded = true;

    $id = (int)($_SESSION['user_id'] ?? 0);
    if ($id < 1) return null;

    $st = db()->prepare(
        'SELECT id, name, email, role, phone, campus_id, avatar, theme, is_active, last_login_at, created_at
         FROM users WHERE id = ? LIMIT 1'
    );
    $st->execute([$id]);
    $row = $st->fetch();

    if (!$row || (int)$row['is_active'] !== 1) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }
    $_SESSION['role']      = $row['role'];
    $_SESSION['user_name'] = $row['name'];
    return $user = $row;
}

function current_user_id(): ?int
{
    $u = auth_user();
    return $u ? (int)$u['id'] : null;
}

function is_admin(): bool
{
    $u = auth_user();
    return $u !== null && $u['role'] === 'admin';
}

function safe_next_path(?string $path): ?string
{
    $path = trim((string)$path);
    if ($path === '' || strlen($path) > 255 || str_contains($path, '..')) return null;
    return preg_match('#^[A-Za-z0-9_\-/]+\.php(\?[A-Za-z0-9_=&%+\-\.]*)?$#', $path) ? $path : null;
}

function redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

function require_login(): void
{
    if (auth_user()) return;
    $uri  = (string)($_SERVER['REQUEST_URI'] ?? '');
    if (BASE_URL !== '' && str_starts_with($uri, BASE_URL)) {
        $uri = substr($uri, strlen(BASE_URL));
    }
    $rel  = ltrim($uri, '/');
    $next = safe_next_path($rel);
    flash('warning', 'Silakan masuk untuk melanjutkan.');
    redirect(BASE_URL . '/auth/login.php' . ($next ? '?next=' . rawurlencode($next) : ''));
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        abort_http(403, 'Anda tidak memiliki hak akses ke halaman ini.');
    }
}

function require_guest(): void
{
    if (auth_user()) redirect(BASE_URL . '/account/profile.php');
}

function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

function login_is_locked(string $email): bool
{
    $st = db()->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE attempted_at > (NOW() - INTERVAL ? SECOND) AND (email = ? OR ip_address = ?)'
    );
    $st->bindValue(1, LOGIN_LOCK_SECONDS, PDO::PARAM_INT);
    $st->bindValue(2, strtolower($email));
    $st->bindValue(3, client_ip());
    $st->execute();
    return (int)$st->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
}

function login_register_failure(string $email): void
{
    $pdo = db();
    $pdo->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)')
        ->execute([strtolower($email), client_ip()]);
    $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
}

function login_reset_attempts(string $email): void
{
    db()->prepare('DELETE FROM login_attempts WHERE email = ? OR ip_address = ?')
        ->execute([strtolower($email), client_ip()]);
}

function save_image_upload(array $file, string $subdir, int $maxBytes = UPLOAD_MAX_BYTES): array
{
    if (!in_array($subdir, ['lost', 'found', 'avatars'], true)) {
        return ['ok' => false, 'error' => 'Folder tujuan tidak valid.'];
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Upload gagal.'];
    }
    if ($file['size'] > $maxBytes) {
        $mb = (int)max(1, round($maxBytes / 1048576));
        return ['ok' => false, 'error' => "Ukuran gambar maksimal {$mb} MB."];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $info = isset(UPLOAD_ALLOWED_MIME[$mime]) ? @getimagesize($file['tmp_name']) : false;
    if ($info === false || ($info[0] * $info[1]) > 25_000_000) {
        return ['ok' => false, 'error' => 'Format harus JPG, PNG, atau WEBP dengan dimensi valid.'];
    }
    $name = bin2hex(random_bytes(16)) . '.' . UPLOAD_ALLOWED_MIME[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_PATH . "/$subdir/$name")) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file.'];
    }
    return ['ok' => true, 'filename' => $name];
}

function admin_log(PDO $pdo, string $action, ?string $table = null, ?int $targetId = null, ?string $details = null): void
{
    $st = $pdo->prepare('INSERT INTO admin_logs (admin_id, action, target_table, target_id, details, ip_address, user_agent)
                         VALUES (?,?,?,?,?,?,?)');
    $st->execute([
        current_user_id(), $action, $table, $targetId, $details,
        client_ip(),
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);
}

function generate_tracking_code(string $prefix): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 8; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return strtoupper($prefix) . '-' . $code;
}
