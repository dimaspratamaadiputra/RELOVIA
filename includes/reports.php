<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/matching.php';

function report_table(string $type): string
{
    return $type === 'lost' ? 'lost_reports' : 'found_reports';
}

function report_label(string $type): string
{
    return $type === 'lost' ? 'barang hilang' : 'barang ditemukan';
}

function owner_statuses(): array { return ['open', 'reunited', 'closed']; }
function admin_statuses(): array { return ['open', 'matched', 'reunited', 'closed']; }
function allowed_statuses(): array { return is_admin() ? admin_statuses() : owner_statuses(); }

function is_report_owner(array $r): bool
{
    $uid = current_user_id();
    return $uid !== null && isset($r['user_id']) && $r['user_id'] !== null && (int)$r['user_id'] === $uid;
}

function can_manage_report(array $r): bool
{
    return is_admin() || is_report_owner($r);
}

function can_edit_report(array $r): bool
{
    return can_manage_report($r) && (is_admin() || ($r['status'] ?? '') !== 'reunited');
}

function can_delete_report(array $r): bool
{
    return is_admin() || (is_report_owner($r) && in_array($r['status'] ?? '', ['open', 'closed'], true));
}

function report_load_meta(string $type, int $id): ?array
{
    if (!valid_type($type) || $id < 1) return null;
    $st = db()->prepare('SELECT id, user_id, tracking_code, reporter_name, title, status, image FROM ' . report_table($type) . ' WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) return null;
    $row['type'] = $type;
    $row['user_id'] = $row['user_id'] !== null ? (int)$row['user_id'] : null;
    return $row;
}

function report_load_full(string $type, int $id): ?array
{
    if (!valid_type($type) || $id < 1) return null;
    $st = db()->prepare('SELECT * FROM ' . report_table($type) . ' WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) return null;
    $row['type']     = $type;
    $row['user_id']  = $row['user_id'] !== null ? (int)$row['user_id'] : null;
    $row['location'] = $row[$type === 'lost' ? 'location_lost' : 'location_found'];
    $row['date']     = $row[$type === 'lost' ? 'date_lost' : 'date_found'];
    $row['time']     = $type === 'lost' && !empty($row['time_lost']) ? substr((string)$row['time_lost'], 0, 5) : '';
    return $row;
}

function category_exists(int $id): bool
{
    $st = db()->prepare('SELECT 1 FROM categories WHERE id = ?');
    $st->execute([$id]);
    return (bool)$st->fetchColumn();
}

function validate_report_input(string $type, array $in): array
{
    $errors = [];
    $d = [
        'title'            => normalize_spaces((string)($in['title'] ?? '')),
        'category_id'      => (int)($in['category_id'] ?? 0),
        'description'      => trim(str_replace(["\r\n", "\r"], "\n", (string)($in['description'] ?? ''))),
        'color'            => normalize_spaces((string)($in['color'] ?? '')),
        'brand'            => normalize_spaces((string)($in['brand'] ?? '')),
        'location'         => normalize_spaces((string)($in['location'] ?? '')),
        'date'             => trim((string)($in['date'] ?? '')),
        'time'             => trim((string)($in['time'] ?? '')),
        'storage_location' => normalize_spaces((string)($in['storage_location'] ?? '')),
        'contact_name'     => normalize_spaces((string)($in['contact_name'] ?? '')),
        'contact_phone'    => normalize_spaces((string)($in['contact_phone'] ?? '')),
    ];
    $d['description'] = (string)preg_replace('/[^\P{C}\n]/u', '', $d['description']);

    $len = mb_strlen($d['title']);
    if ($len < 3 || $len > 150) $errors['title'] = 'Nama barang harus 3-150 karakter.';

    if ($d['category_id'] < 1 || !category_exists($d['category_id'])) $errors['category_id'] = 'Pilih kategori yang valid.';

    $len = mb_strlen($d['description']);
    if ($len < 10 || $len > 2000) $errors['description'] = 'Deskripsi harus 10-2000 karakter (ciri khusus, kondisi, isi barang).';

    if (mb_strlen($d['color']) > 40)  $errors['color'] = 'Warna maksimal 40 karakter.';
    if (mb_strlen($d['brand']) > 80)  $errors['brand'] = 'Merek maksimal 80 karakter.';

    $len = mb_strlen($d['location']);
    if ($len < 3 || $len > 150) $errors['location'] = ($type === 'lost' ? 'Lokasi kehilangan' : 'Lokasi ditemukan') . ' harus 3-150 karakter.';

    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $d['date']);
    if (!$dt || $dt->format('Y-m-d') !== $d['date']) {
        $errors['date'] = 'Tanggal tidak valid.';
    } else {
        $today = new DateTimeImmutable('today');
        if ($dt > $today) $errors['date'] = 'Tanggal tidak boleh di masa depan.';
        elseif ($dt < $today->modify('-' . REPORT_MAX_AGE_DAYS . ' days')) $errors['date'] = 'Tanggal terlalu lama (maksimal ' . REPORT_MAX_AGE_DAYS . ' hari lalu).';
    }

    if ($type === 'lost') {
        if ($d['time'] !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $d['time'])) $errors['time'] = 'Format jam tidak valid (JJ:MM).';
        if (empty($errors['date']) && $d['time'] !== '' && empty($errors['time'])
            && $d['date'] === date('Y-m-d') && $d['time'] > date('H:i')) {
            $errors['time'] = 'Jam tidak boleh di masa depan.';
        }
    } else {
        $d['time'] = '';
        if (mb_strlen($d['storage_location']) > 150) $errors['storage_location'] = 'Maksimal 150 karakter.';
    }

    $len = mb_strlen($d['contact_name']);
    if ($len < 3 || $len > 100 || !preg_match("/^[\p{L}\p{M}\s.'\-]+$/u", $d['contact_name'])) {
        $errors['contact_name'] = 'Nama kontak 3-100 karakter, hanya huruf dan tanda baca nama.';
    }
    $wa = wa_normalize($d['contact_phone']);
    if ($wa === null) {
        $errors['contact_phone'] = 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.';
    } else {
        $d['contact_phone'] = $wa;
    }
    return [$d, $errors];
}

function save_report_photo(array $file, string $type): array
{
    if (!valid_type($type)) return ['ok' => false, 'error' => 'Jenis laporan tidak valid.'];
    $limitMb = (int)(REPORT_PHOTO_MAX_BYTES / 1048576);
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => "Ukuran foto melebihi batas ($limitMb MB)."];
    }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Unggahan foto gagal. Coba lagi.'];
    }
    if ($file['size'] > REPORT_PHOTO_MAX_BYTES) {
        return ['ok' => false, 'error' => "Ukuran foto maksimal $limitMb MB."];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $info = isset(UPLOAD_ALLOWED_MIME[$mime]) ? @getimagesize($file['tmp_name']) : false;
    if ($info === false) return ['ok' => false, 'error' => 'Format foto harus JPG, PNG, atau WEBP.'];
    [$w, $h] = $info;
    if ($w < 100 || $h < 100)   return ['ok' => false, 'error' => 'Resolusi foto minimal 100x100 piksel.'];
    if ($w * $h > 25_000_000)   return ['ok' => false, 'error' => 'Resolusi foto terlalu besar.'];

    if (!function_exists('imagecreatefromstring')) {
        return save_image_upload($file, $type, REPORT_PHOTO_MAX_BYTES);
    }
    $src = @imagecreatefromstring((string)file_get_contents($file['tmp_name']));
    if ($src === false) return ['ok' => false, 'error' => 'Gambar rusak atau tidak dapat dibaca.'];

    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($file['tmp_name']);
        $rot = match ((int)($exif['Orientation'] ?? 1)) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
        if ($rot !== 0 && ($r = imagerotate($src, $rot, 0)) !== false) { imagedestroy($src); $src = $r; }
    }
    $w = imagesx($src);
    $h = imagesy($src);
    $scale = min(1.0, REPORT_PHOTO_MAX_PX / max($w, $h));
    $nw = max(1, (int)round($w * $scale));
    $nh = max(1, (int)round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    $name = bin2hex(random_bytes(16)) . '.jpg';
    $ok = imagejpeg($dst, UPLOAD_PATH . "/$type/$name", 85);
    imagedestroy($src);
    imagedestroy($dst);
    return $ok ? ['ok' => true, 'filename' => $name] : ['ok' => false, 'error' => 'Gagal menyimpan foto.'];
}

function delete_report_photo(string $type, ?string $name): void
{
    if (valid_type($type) && $name && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
        $path = UPLOAD_PATH . "/$type/$name";
        if (is_file($path)) @unlink($path);
    }
}

function report_create_blocked(int $userId): bool
{
    $st = db()->prepare("SELECT COUNT(*) FROM user_activities
                         WHERE user_id = ? AND action = 'report_create' AND created_at > (NOW() - INTERVAL 1 HOUR)");
    $st->execute([$userId]);
    return (int)$st->fetchColumn() >= REPORTS_PER_HOUR;
}

function create_report(string $type, int $userId, array $d, ?string $image): int
{
    $pdo = db();
    $common = [$userId, $d['contact_name'], $d['contact_phone'], $d['category_id'], $d['title'], $d['description'],
               $d['color'] !== '' ? $d['color'] : null, $d['brand'] !== '' ? $d['brand'] : null, $d['location'], $d['date']];
    for ($try = 0; $try < 5; $try++) {
        $code = generate_tracking_code($type === 'lost' ? 'L' : 'F');
        try {
            if ($type === 'lost') {
                $pdo->prepare("INSERT INTO lost_reports
                    (tracking_code, user_id, reporter_name, reporter_contact, category_id, title, description, color, brand,
                     location_lost, date_lost, time_lost, image, status)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?, 'open')")
                    ->execute(array_merge([$code], $common, [$d['time'] !== '' ? $d['time'] . ':00' : null, $image]));
            } else {
                $pdo->prepare("INSERT INTO found_reports
                    (tracking_code, user_id, reporter_name, reporter_contact, category_id, title, description, color, brand,
                     location_found, date_found, storage_location, image, status)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?, 'open')")
                    ->execute(array_merge([$code], $common, [$d['storage_location'] !== '' ? $d['storage_location'] : null, $image]));
            }
            $id = (int)$pdo->lastInsertId();
            log_activity($userId, 'report_create', 'Laporan ' . report_label($type) . ': ' . mb_substr($d['title'], 0, 80));
            return $id;
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') throw $e;
        }
    }
    throw new RuntimeException('Gagal membuat kode pelacakan unik.');
}

function update_report(string $type, int $id, array $d, ?string $newImage, bool $removeImage): array
{
    $meta = report_load_meta($type, $id);
    if (!$meta)                    return ['ok' => false, 'message' => 'Laporan tidak ditemukan.'];
    if (!can_edit_report($meta))   return ['ok' => false, 'message' => 'Anda tidak berhak mengubah laporan ini.'];

    $image = $meta['image'];
    if ($newImage)         $image = $newImage;
    elseif ($removeImage)  $image = null;

    $t = report_table($type);
    $common = [$d['contact_name'], $d['contact_phone'], $d['category_id'], $d['title'], $d['description'],
               $d['color'] !== '' ? $d['color'] : null, $d['brand'] !== '' ? $d['brand'] : null, $d['location'], $d['date']];
    if ($type === 'lost') {
        $sql = "UPDATE $t SET reporter_name=?, reporter_contact=?, category_id=?, title=?, description=?, color=?, brand=?,
                location_lost=?, date_lost=?, time_lost=?, image=? WHERE id=?";
        $params = array_merge($common, [$d['time'] !== '' ? $d['time'] . ':00' : null, $image, $id]);
    } else {
        $sql = "UPDATE $t SET reporter_name=?, reporter_contact=?, category_id=?, title=?, description=?, color=?, brand=?,
                location_found=?, date_found=?, storage_location=?, image=? WHERE id=?";
        $params = array_merge($common, [$d['storage_location'] !== '' ? $d['storage_location'] : null, $image, $id]);
    }
    if (!is_admin()) {
        $sql .= ' AND user_id = ?';
        $params[] = current_user_id();
    }
    $st = db()->prepare($sql);
    $st->execute($params);

    if ($meta['image'] && $meta['image'] !== $image) delete_report_photo($type, $meta['image']);
    log_activity((int)current_user_id(), 'report_update', "Laporan #$id (" . report_label($type) . ') diperbarui');
    try { report_event_updated($type, $id); } catch (Throwable $e) { error_log('report_event_updated: ' . $e->getMessage()); }
    if (is_admin()) {
        admin_log(db(), 'report_update', $t, $id, 'Mengubah laporan [' . $meta['tracking_code'] . ']: ' . mb_substr($d['title'], 0, 80));
    }
    return ['ok' => true, 'message' => 'Laporan berhasil diperbarui.'];
}

function report_change_status(string $type, int $id, string $status): array
{
    $meta = report_load_meta($type, $id);
    if (!$meta)                                   return ['ok' => false, 'message' => 'Laporan tidak ditemukan.'];
    if (!can_manage_report($meta))                return ['ok' => false, 'message' => 'Anda tidak berhak mengubah status laporan ini.'];
    if (!in_array($status, allowed_statuses(), true)) return ['ok' => false, 'message' => 'Status tersebut tidak diizinkan untuk peran Anda.'];
    if ($meta['status'] === $status)              return ['ok' => true,  'message' => 'Status tidak berubah.'];

    db()->prepare('UPDATE ' . report_table($type) . ' SET status = ? WHERE id = ?')->execute([$status, $id]);
    $label = status_info($type, $status)[0];
    $oldLabel = status_info($type, (string)$meta['status'])[0];
    log_activity((int)current_user_id(), 'report_status', "Status laporan #$id ($type) menjadi $label");
    $byAdminNotOwner = is_admin() && !is_report_owner($meta);
    if (is_admin()) {
        admin_log(db(), 'report_status', report_table($type), $id, "Status [{$meta['tracking_code']}] {$meta['title']}: $oldLabel -> $label");
    }
    try { report_event_status($type, $id, $meta, $status, $byAdminNotOwner); } catch (Throwable $e) { error_log('report_event_status: ' . $e->getMessage()); }
    return ['ok' => true, 'message' => "Status laporan diubah menjadi $label."];
}

function report_verify(string $type, int $id, bool $verify = true): array
{
    if (!is_admin()) return ['ok' => false, 'message' => 'Hanya admin yang dapat memverifikasi laporan.'];
    if (!schema_has_report_verification()) {
        return ['ok' => false, 'message' => 'Kolom verifikasi belum tersedia. Jalankan migrasi Tahap 6 terlebih dahulu.'];
    }
    $meta = report_load_meta($type, $id);
    if (!$meta) return ['ok' => false, 'message' => 'Laporan tidak ditemukan.'];

    $t = report_table($type);
    if ($verify) {
        db()->prepare("UPDATE $t SET is_verified = 1, verified_at = NOW(), verified_by = ? WHERE id = ?")
            ->execute([current_user_id(), $id]);
        admin_log(db(), 'report_verify', $t, $id, "Memverifikasi laporan [{$meta['tracking_code']}]: " . mb_substr($meta['title'], 0, 80));
        if ($meta['user_id'] && !is_report_owner($meta)) {
            notify_user(
                $meta['user_id'],
                'status',
                'Laporan Anda telah diverifikasi admin',
                'Laporan "' . mb_substr($meta['title'], 0, 60) . '" telah diverifikasi oleh admin kampus.',
                "item.php?type=$type&id=$id",
                "verified:$type:$id"
            );
        }
        return ['ok' => true, 'message' => 'Laporan berhasil diverifikasi.'];
    }

    db()->prepare("UPDATE $t SET is_verified = 0, verified_at = NULL, verified_by = NULL WHERE id = ?")
        ->execute([$id]);
    admin_log(db(), 'report_unverify', $t, $id, "Membatalkan verifikasi [{$meta['tracking_code']}]: " . mb_substr($meta['title'], 0, 80));
    return ['ok' => true, 'message' => 'Status verifikasi laporan dibatalkan.'];
}

function report_delete(string $type, int $id, bool $isFake = false, string $reason = ''): array
{
    $meta = report_load_meta($type, $id);
    if (!$meta) return ['ok' => false, 'message' => 'Laporan tidak ditemukan.'];
    if (!can_delete_report($meta)) {
        return ['ok' => false, 'message' => is_report_owner($meta)
            ? 'Laporan berstatus MATCHED atau COMPLETED hanya dapat dihapus oleh admin.'
            : 'Anda tidak berhak menghapus laporan ini.'];
    }
    $sql = 'DELETE FROM ' . report_table($type) . ' WHERE id = ?';
    $params = [$id];
    if (!is_admin()) { $sql .= ' AND user_id = ?'; $params[] = current_user_id(); }
    $st = db()->prepare($sql);
    $st->execute($params);
    if ($st->rowCount() < 1) return ['ok' => false, 'message' => 'Laporan tidak dapat dihapus.'];

    delete_report_photo($type, $meta['image']);
    $reason = trim(mb_substr($reason, 0, 150));
    log_activity((int)current_user_id(), 'report_delete', "Laporan #$id (" . report_label($type) . ') dihapus: ' . mb_substr($meta['title'], 0, 60));
    if (is_admin()) {
        $actionName = $isFake ? 'report_delete_fake' : 'report_delete';
        $detail = ($isFake ? 'Menghapus laporan palsu/spam' : 'Menghapus laporan')
            . " [{$meta['tracking_code']}]: " . mb_substr($meta['title'], 0, 70)
            . ($reason !== '' ? " (Alasan: $reason)" : '');
        admin_log(db(), $actionName, report_table($type), $id, $detail);
        if (!is_report_owner($meta) && $meta['user_id']) {
            $notifMsg = 'Laporan "' . mb_substr($meta['title'], 0, 60) . '" dihapus oleh admin.';
            if ($isFake) {
                $notifMsg = 'Laporan "' . mb_substr($meta['title'], 0, 60) . '" dihapus oleh admin karena terindikasi tidak valid/palsu'
                    . ($reason !== '' ? " ($reason)." : '.');
            } elseif ($reason !== '') {
                $notifMsg .= " Alasan: $reason.";
            }
            notify_user($meta['user_id'], 'system', $isFake ? 'Laporan dihapus oleh admin' : 'Laporan Anda dihapus admin', $notifMsg, null);
        }
    }
    return ['ok' => true, 'message' => $isFake ? 'Laporan palsu berhasil dihapus dan dicatat di log.' : 'Laporan berhasil dihapus.'];
}

function contact_views_blocked(int $userId): bool
{
    $st = db()->prepare("SELECT COUNT(*) FROM user_activities
                         WHERE user_id = ? AND action = 'contact_reporter' AND created_at > (NOW() - INTERVAL 1 HOUR)");
    $st->execute([$userId]);
    return (int)$st->fetchColumn() >= CONTACT_VIEWS_PER_HOUR;
}

function report_wa_number(string $type, int $id): ?string
{
    $st = db()->prepare('SELECT reporter_contact FROM ' . report_table($type) . ' WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $c = $st->fetchColumn();
    return $c === false ? null : wa_normalize((string)$c);
}

function admin_report_where(array $f): array
{
    $sql = ' WHERE 1=1';
    $p = [];
    if (!empty($f['status']) && in_array($f['status'], admin_statuses(), true)) {
        $sql .= ' AND status = ?';
        $p[] = $f['status'];
    }
    if (!empty($f['category_id']) && (int)$f['category_id'] > 0) {
        $sql .= ' AND category_id = ?';
        $p[] = (int)$f['category_id'];
    }
    if (schema_has_report_verification() && isset($f['verified']) && ($f['verified'] === '1' || $f['verified'] === '0')) {
        $sql .= ' AND is_verified = ?';
        $p[] = (int)$f['verified'];
    }
    if (isset($f['q']) && $f['q'] !== '') {
        $like = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], (string)$f['q']) . '%';
        $sql .= " AND (title LIKE ? ESCAPE '|' OR tracking_code LIKE ? ESCAPE '|' OR owner_name LIKE ? ESCAPE '|' OR location LIKE ? ESCAPE '|' OR description LIKE ? ESCAPE '|')";
        array_push($p, $like, $like, $like, $like, $like);
    }
    return [$sql, $p];
}

function admin_reports_base(?string $only): string
{
    $ver = schema_has_report_verification() ? 'r.is_verified, r.verified_at,' : '0 AS is_verified, NULL AS verified_at,';
    $lost = "SELECT 'lost' AS type, r.id, r.tracking_code, r.title, r.description, r.status, $ver r.image,
                    r.created_at, r.date_lost AS event_date, r.user_id, r.category_id, r.location_lost AS location,
                    c.name AS category_name, c.icon AS category_icon,
                    COALESCE(u.name, r.reporter_name) AS owner_name, r.reporter_name
             FROM lost_reports r
             JOIN categories c ON c.id = r.category_id
             LEFT JOIN users u ON u.id = r.user_id";
    $found = "SELECT 'found' AS type, r.id, r.tracking_code, r.title, r.description, r.status, $ver r.image,
                     r.created_at, r.date_found AS event_date, r.user_id, r.category_id, r.location_found AS location,
                     c.name AS category_name, c.icon AS category_icon,
                     COALESCE(u.name, r.reporter_name) AS owner_name, r.reporter_name
              FROM found_reports r
              JOIN categories c ON c.id = r.category_id
              LEFT JOIN users u ON u.id = r.user_id";
    return match ($only) { 'lost' => $lost, 'found' => $found, default => "($lost) UNION ALL ($found)" };
}

function admin_count_reports(array $f): int
{
    [$w, $p] = admin_report_where($f);
    $st = db()->prepare('SELECT COUNT(*) FROM (' . admin_reports_base(valid_type($f['type'] ?? null)) . ') t' . $w);
    foreach ($p as $i => $v) $st->bindValue($i + 1, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    $st->execute();
    return (int)$st->fetchColumn();
}

function admin_list_reports(array $f, int $limit, int $offset): array
{
    [$w, $p] = admin_report_where($f);
    $dir = (($f['sort'] ?? 'new') === 'old') ? 'ASC' : 'DESC';
    $st = db()->prepare('SELECT * FROM (' . admin_reports_base(valid_type($f['type'] ?? null)) . ') t' . $w
                        . " ORDER BY created_at $dir, id $dir LIMIT ? OFFSET ?");
    foreach ($p as $i => $v) $st->bindValue($i + 1, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    $st->bindValue(count($p) + 1, $limit, PDO::PARAM_INT);
    $st->bindValue(count($p) + 2, $offset, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}
