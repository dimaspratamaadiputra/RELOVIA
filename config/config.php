<?php
declare(strict_types=1);

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'config.php') { http_response_code(403); exit; }

define('ROOT_PATH', dirname(__DIR__));

(function (): void {
    $envFile = ROOT_PATH . '/.env';
    if (!is_file($envFile) || !is_readable($envFile)) return;
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$lines) return;
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v);
        if ($k === '' || isset($_ENV[$k])) continue;
        if ((str_starts_with($v, '"') && str_ends_with($v, '"')) || (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
            $v = substr($v, 1, -1);
        }
        $_ENV[$k] = $v;
    }
})();

if (!function_exists('env_val')) {
    function env_val(string $key, string $default = ''): string
    {
        if (isset($_ENV[$key])) return (string)$_ENV[$key];
        $g = getenv($key);
        return $g !== false ? (string)$g : $default;
    }
}

$autoBase = (function (): string {
    $root = str_replace('\\', '/', (string)realpath(ROOT_PATH));
    $doc  = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    if (empty($_SERVER['DOCUMENT_ROOT']) || $doc === '' || stripos($root . '/', $doc . '/') !== 0) {
        return '/campus-lost-found';
    }
    $rel = trim(substr($root, strlen($doc)), '/');
    return $rel === '' ? '' : '/' . implode('/', array_map('rawurlencode', explode('/', $rel)));
})();
$rawBase = rtrim(env_val('BASE_URL', $autoBase), '/');

define('APP_ENV',     env_val('APP_ENV', 'development'));
define('APP_NAME',    env_val('APP_NAME', 'Temuvaro'));
define('BASE_URL',    $rawBase);
define('FORCE_HTTPS', filter_var(env_val('FORCE_HTTPS', 'false'), FILTER_VALIDATE_BOOLEAN));

define('DB_HOST',    env_val('DB_HOST', '127.0.0.1'));
define('DB_NAME',    env_val('DB_NAME', 'campus_lost_found'));
define('DB_USER',    env_val('DB_USER', 'root'));
define('DB_PASS',    env_val('DB_PASS', ''));
define('DB_CHARSET', env_val('DB_CHARSET', 'utf8mb4'));

define('APP_TAGLINE',       env_val('APP_TAGLINE', 'Pusat Barang Hilang & Temuan Kampus'));
define('APP_CAMPUS_NAME',   env_val('APP_CAMPUS_NAME', 'Kawasan Kampus Terpadu'));
define('APP_CONTACT_EMAIL', env_val('APP_CONTACT_EMAIL', 'halo@temuvaro.id'));
define('APP_CONTACT_PHONE', env_val('APP_CONTACT_PHONE', '+62 811 2340 5678'));
define('APP_CONTACT_ADDR',  env_val('APP_CONTACT_ADDR', 'Pusat Layanan Terpadu & Pos Keamanan Kampus'));
define('ITEMS_PER_PAGE',    12);

define('PASSWORD_MIN_LEN',  8);
define('AVATAR_SIZE',       256);
define('ACTIVITY_PER_PAGE', 15);
define('USERS_PER_PAGE',    15);
define('REGISTER_MAX_PER_IP_HOUR', 5);

define('REPORT_PHOTO_MAX_BYTES', 5 * 1024 * 1024);
define('REPORT_PHOTO_MAX_PX',    1280);
define('REPORT_MAX_AGE_DAYS',    365);
define('REPORTS_PER_HOUR',       10);
define('CONTACT_VIEWS_PER_HOUR', 15);

define('MATCH_MIN_SCORE',        40);
define('MATCH_NOTIFY_SCORE',     55);
define('MATCH_STRONG_SCORE',     75);
define('MATCH_MAX_PER_REPORT',   10);
define('MATCH_CANDIDATE_LIMIT',  300);
define('MATCH_WINDOW_DAYS',      90);
define('NOTIF_POLL_SECONDS',     45);
define('NOTIF_RETENTION_DAYS',   180);
define('NOTIF_PER_PAGE',         15);

define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('LOG_PATH',    ROOT_PATH . '/logs');

define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024);
define('UPLOAD_ALLOWED_MIME', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']);

define('SESSION_NAME',      'temuvaro_session');
define('SESSION_LIFETIME',  7200);
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCK_SECONDS', 300);

define('MATCH_THRESHOLD', 0.30);

date_default_timezone_set('Asia/Jakarta');

if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}
ini_set('log_errors', '1');
ini_set('error_log', LOG_PATH . '/php_error.log');
