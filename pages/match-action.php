<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/matching.php';

require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') abort_http(405, 'Metode tidak diizinkan.');
csrf_require();

$id     = (int)($_POST['match_id'] ?? 0);
$action = (string)($_POST['action'] ?? '');
$back   = safe_next_path($_POST['return'] ?? null) ?? (is_admin() ? 'admin/matches.php' : 'account/matches.php');

switch ($action) {
    case 'reject':  $res = match_reject($id); break;
    case 'confirm': $res = match_confirm($id); if (!$res['ok'] && !is_admin()) abort_http(403, 'Hanya admin yang dapat mengonfirmasi kecocokan.'); break;
    default:        abort_http(400, 'Aksi tidak dikenal.');
}
flash($res['ok'] ? 'success' : 'danger', $res['message']);
redirect(url($back));
