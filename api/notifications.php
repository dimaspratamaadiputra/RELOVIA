<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/notifications.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function api_out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$uid = current_user_id();
if (!$uid) api_out(['ok' => false, 'error' => 'Belum masuk.'], 401);

$method = $_SERVER['REQUEST_METHOD'];
$action = (string)($method === 'POST' ? ($_POST['action'] ?? '') : ($_GET['action'] ?? 'summary'));

try {
    if ($method === 'GET') {
        switch ($action) {
            case 'count':
                api_out(['ok' => true, 'unread' => notif_unread_count($uid)]);
            case 'summary':
                $limit = max(1, min(10, (int)($_GET['limit'] ?? 8)));
                $items = array_map('notif_format', notif_fetch(['user_id' => $uid], $limit, 0));
                api_out(['ok' => true, 'unread' => notif_unread_count($uid), 'items' => $items]);
            case 'list':
                $f = ['user_id' => $uid, 'unread' => ($_GET['filter'] ?? '') === 'unread', 'type' => (string)($_GET['type'] ?? '')];
                $total = notif_count($f);
                $pages = max(1, (int)ceil($total / NOTIF_PER_PAGE));
                $page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
                $items = array_map('notif_format', notif_fetch($f, NOTIF_PER_PAGE, ($page - 1) * NOTIF_PER_PAGE));
                api_out(['ok' => true, 'unread' => notif_unread_count($uid), 'total' => $total, 'page' => $page, 'pages' => $pages, 'items' => $items]);
            default:
                api_out(['ok' => false, 'error' => 'Aksi tidak dikenal.'], 400);
        }
    }

    if ($method === 'POST') {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
        if (!csrf_verify(is_string($token) ? $token : null)) {
            api_out(['ok' => false, 'error' => 'Token keamanan tidak valid. Muat ulang halaman.'], 419);
        }
        switch ($action) {
            case 'read':
                $changed = notif_mark_read($uid, (int)($_POST['id'] ?? 0));
                api_out(['ok' => true, 'changed' => $changed, 'unread' => notif_unread_count($uid)]);
            case 'read_all':
                $n = notif_mark_all_read($uid);
                api_out(['ok' => true, 'changed' => $n, 'unread' => 0]);
            default:
                api_out(['ok' => false, 'error' => 'Aksi tidak dikenal.'], 400);
        }
    }
    api_out(['ok' => false, 'error' => 'Metode tidak diizinkan.'], 405);
} catch (Throwable $e) {
    error_log('api/notifications: ' . $e->getMessage());
    api_out(['ok' => false, 'error' => 'Terjadi kesalahan pada server.'], 500);
}
