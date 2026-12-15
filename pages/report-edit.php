<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/reports.php';
require_once __DIR__ . '/../includes/report_form.php';

require_login();

$type = valid_type($_REQUEST['type'] ?? null);
$id   = (int)($_REQUEST['id'] ?? 0);
$row  = $type ? report_load_full($type, $id) : null;

if (!$row)                    abort_http(404, 'Laporan tidak ditemukan.');
if (!can_manage_report($row)) abort_http(403, 'Hanya pemilik laporan atau admin yang dapat mengubah laporan ini.');
if (!can_edit_report($row))   {
    flash('warning', 'Laporan berstatus COMPLETED tidak dapat diubah. Buka kembali laporan lebih dulu bila perlu.');
    redirect(url("item.php?type=$type&id=$id"));
}

$errors = [];
$v = [
    'title' => $row['title'], 'category_id' => $row['category_id'], 'description' => $row['description'],
    'color' => (string)$row['color'], 'brand' => (string)$row['brand'], 'location' => $row['location'],
    'date' => $row['date'], 'time' => $row['time'], 'storage_location' => (string)($row['storage_location'] ?? ''),
    'contact_name' => $row['reporter_name'], 'contact_phone' => phone_display(wa_normalize($row['reporter_contact']) ?? ''),
];
if ($v['contact_phone'] === '') $v['contact_phone'] = (string)$row['reporter_contact'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $v = array_merge($v, $_POST);
    [$data, $errors] = validate_report_input($type, $_POST);

    $newImage = null;
    if (isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = save_report_photo($_FILES['photo'], $type);
        if ($up['ok']) $newImage = $up['filename']; else $errors['photo'] = $up['error'];
    }
    if (!$errors) {
        $res = update_report($type, $id, $data, $newImage, !empty($_POST['remove_photo']));
        if ($res['ok']) {
            flash('success', $res['message']);
            redirect(url("item.php?type=$type&id=$id"));
        }
        $errors['form'] = $res['message'];
    }
    delete_report_photo($type, $newImage);
}

render_header('Edit Laporan', ['active' => $type === 'lost' ? 'lost' : 'found']);
render_report_form($type, $v, $errors, [
    'mode' => 'edit', 'action' => url('pages/report-edit.php'), 'id' => $id,
    'image_url' => item_image_url($row),
    'notice' => is_report_owner($row) ? null : 'Anda mengubah laporan milik pengguna lain sebagai admin. Perubahan dicatat di log admin.',
]);
render_footer();
