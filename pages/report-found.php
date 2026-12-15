<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/reports.php';
require_once __DIR__ . '/../includes/report_form.php';

require_login();
$errors = [];
$v = report_form_defaults(auth_user());

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['from'] ?? '') === 'lost' && ($src = get_report('lost', (int)($_GET['id'] ?? 0))) && $src['status'] !== 'closed') {
    $v = array_merge($v, ['title' => $src['title'], 'category_id' => $src['category_id'], 'color' => (string)$src['color'], 'brand' => (string)$src['brand']]);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$v, $errors] = handle_report_create('found');
}

render_header('Lapor Barang Ditemukan', ['active' => 'found']);
render_report_form('found', $v, $errors, ['mode' => 'create', 'action' => url('pages/report-found.php')]);
render_footer();
