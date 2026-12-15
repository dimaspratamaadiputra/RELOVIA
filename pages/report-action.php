<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/reports.php';

require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    abort_http(405, 'Metode tidak diizinkan.');
}
csrf_require();

$type   = valid_type($_POST['type'] ?? null);
$id     = (int)($_POST['id'] ?? 0);
$action = (string)($_POST['action'] ?? '');
$back   = safe_next_path($_POST['return'] ?? null) ?? (is_admin() ? 'admin/reports.php' : 'account/my-reports.php');

if (!$type || $id < 1) abort_http(404, 'Laporan tidak ditemukan.');

switch ($action) {
    case 'set_status':
        $res = report_change_status($type, $id, (string)($_POST['status'] ?? ''));
        break;
    case 'verify':
        $res = report_verify($type, $id, true);
        break;
    case 'unverify':
        $res = report_verify($type, $id, false);
        break;
    case 'delete':
        $res = report_delete($type, $id, false, (string)($_POST['reason'] ?? ''));
        if ($res['ok'] && str_starts_with($back, 'item.php')) {
            $back = is_admin() ? 'admin/reports.php' : 'account/my-reports.php';
        }
        break;
    case 'delete_fake':
        if (!is_admin()) abort_http(403, 'Hanya admin yang dapat menghapus laporan palsu.');
        $preset = trim((string)($_POST['reason_preset'] ?? ''));
        $custom = trim((string)($_POST['reason_note'] ?? ''));
        $reason = $preset !== '' && $custom !== '' ? "$preset - $custom" : ($custom !== '' ? $custom : $preset);
        $res = report_delete($type, $id, true, $reason);
        if ($res['ok'] && str_starts_with($back, 'item.php')) {
            $back = 'admin/reports.php';
        }
        break;
    default:
        abort_http(400, 'Aksi tidak dikenal.');
}
flash($res['ok'] ? 'success' : 'danger', $res['message']);
redirect(url($back));
