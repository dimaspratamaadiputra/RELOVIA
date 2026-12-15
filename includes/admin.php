<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

function admin_user_where(array $f): array
{
    $sql = ' WHERE 1=1';
    $p = [];
    if (($f['role'] ?? '') === 'admin' || ($f['role'] ?? '') === 'viewer') {
        $sql .= ' AND u.role = ?';
        $p[] = $f['role'];
    }
    if (($f['status'] ?? '') === 'active')   $sql .= ' AND u.is_active = 1';
    if (($f['status'] ?? '') === 'inactive') $sql .= ' AND u.is_active = 0';
    if (($f['q'] ?? '') !== '') {
        $like = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], (string)$f['q']) . '%';
        $sql .= " AND (u.name LIKE ? ESCAPE '|' OR u.email LIKE ? ESCAPE '|' OR u.campus_id LIKE ? ESCAPE '|')";
        array_push($p, $like, $like, $like);
    }
    return [$sql, $p];
}

function admin_count_users(array $f): int
{
    [$w, $p] = admin_user_where($f);
    $st = db()->prepare('SELECT COUNT(*) FROM users u' . $w);
    $st->execute($p);
    return (int)$st->fetchColumn();
}

function admin_list_users(array $f, int $limit, int $offset): array
{
    [$w, $p] = admin_user_where($f);
    $st = db()->prepare(
        'SELECT u.id, u.name, u.email, u.role, u.phone, u.campus_id, u.avatar, u.is_active, u.last_login_at, u.created_at,
                (SELECT COUNT(*) FROM lost_reports  l WHERE l.user_id = u.id) AS lost_count,
                (SELECT COUNT(*) FROM found_reports f WHERE f.user_id = u.id) AS found_count
         FROM users u' . $w . ' ORDER BY u.id DESC LIMIT ? OFFSET ?'
    );
    foreach ($p as $i => $v) $st->bindValue($i + 1, $v);
    $st->bindValue(count($p) + 1, $limit, PDO::PARAM_INT);
    $st->bindValue(count($p) + 2, $offset, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function admin_user_stats(): array
{
    return array_map('intval', db()->query(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(role = 'admin'), 0) AS admins,
                COALESCE(SUM(is_active = 1), 0)  AS active,
                COALESCE(SUM(is_active = 0), 0)  AS inactive,
                COALESCE(SUM(created_at > (NOW() - INTERVAL 7 DAY)), 0) AS new_week
         FROM users"
    )->fetch());
}

function admin_update_user(string $action, int $targetId): array
{
    $pdo = db();
    $actorId = current_user_id();
    if (!$actorId || !is_admin()) return ['ok' => false, 'message' => 'Akses ditolak.'];
    if ($targetId === $actorId)   return ['ok' => false, 'message' => 'Anda tidak dapat mengubah akun Anda sendiri.'];

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id, name, email, role, is_active FROM users WHERE id = ? FOR UPDATE');
        $st->execute([$targetId]);
        $t = $st->fetch();
        if (!$t) { $pdo->rollBack(); return ['ok' => false, 'message' => 'Pengguna tidak ditemukan.']; }

        switch ($action) {
            case 'deactivate':
                $pdo->prepare('UPDATE users SET is_active = 0 WHERE id = ?')->execute([$targetId]);
                $msg = "Akun {$t['name']} ({$t['email']}) dinonaktifkan.";
                $log = 'user_deactivate';
                break;
            case 'activate':
                $pdo->prepare('UPDATE users SET is_active = 1 WHERE id = ?')->execute([$targetId]);
                $msg = "Akun {$t['name']} ({$t['email']}) diaktifkan kembali.";
                $log = 'user_activate';
                break;
            case 'make_admin':
                $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$targetId]);
                $msg = "{$t['name']} ({$t['email']}) dinaikkan menjadi admin.";
                $log = 'user_make_admin';
                break;
            case 'make_user':
                $pdo->prepare("UPDATE users SET role = 'viewer' WHERE id = ?")->execute([$targetId]);
                $msg = "{$t['name']} ({$t['email']}) diturunkan menjadi pengguna biasa.";
                $log = 'user_make_user';
                break;
            default:
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'Aksi tidak dikenal.'];
        }

        $admins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
        if ($admins < 1) { $pdo->rollBack(); return ['ok' => false, 'message' => 'Harus tersisa minimal satu admin aktif.']; }

        admin_log($pdo, $log, 'users', $targetId, $msg);
        $pdo->commit();
        return ['ok' => true, 'message' => $msg];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('admin_update_user: ' . $e->getMessage());
        return ['ok' => false, 'message' => 'Terjadi kesalahan pada server.'];
    }
}

function admin_dashboard_stats(): array
{
    $pdo = db();
    $hasVer = schema_has_report_verification();
    $verSql = $hasVer
        ? ", COALESCE(SUM(is_verified = 1), 0) AS verified,
             COALESCE(SUM(is_verified = 0 AND status <> 'closed'), 0) AS unverified"
        : ", 0 AS verified, 0 AS unverified";

    $users = admin_user_stats();
    $lost = array_map('intval', $pdo->query(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(status = 'open'), 0) AS open,
                COALESCE(SUM(status = 'matched'), 0) AS matched,
                COALESCE(SUM(status = 'reunited'), 0) AS reunited,
                COALESCE(SUM(status = 'closed'), 0) AS closed
                $verSql
         FROM lost_reports"
    )->fetch());

    $found = array_map('intval', $pdo->query(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(status = 'open'), 0) AS open,
                COALESCE(SUM(status = 'matched'), 0) AS matched,
                COALESCE(SUM(status = 'reunited'), 0) AS reunited,
                COALESCE(SUM(status = 'closed'), 0) AS closed
                $verSql
         FROM found_reports"
    )->fetch());

    $matches = ['pending' => 0, 'confirmed' => 0, 'rejected' => 0];
    foreach ($pdo->query('SELECT status, COUNT(*) AS n FROM report_matches GROUP BY status')->fetchAll() as $r) {
        $matches[$r['status']] = (int)$r['n'];
    }

    $cats      = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $logsToday = (int)$pdo->query('SELECT COUNT(*) FROM admin_logs WHERE DATE(created_at) = CURDATE()')->fetchColumn();
    $logsTotal = (int)$pdo->query('SELECT COUNT(*) FROM admin_logs')->fetchColumn();

    return [
        'users'            => $users,
        'lost'             => $lost,
        'found'            => $found,
        'matches'          => $matches,
        'reunited_total'   => $lost['reunited'] + $found['reunited'],
        'unverified_total' => $lost['unverified'] + $found['unverified'],
        'reports_total'    => $lost['total'] + $found['total'],
        'categories_total' => $cats,
        'logs_today'       => $logsToday,
        'logs_total'       => $logsTotal,
    ];
}

function admin_reports_timeseries(string $range = '14d'): array
{
    $pdo = db();
    $range = in_array($range, ['7d', '14d', '30d', '6m'], true) ? $range : '14d';

    $labels   = [];
    $lost     = [];
    $found    = [];
    $reunited = [];

    if ($range === '6m') {
        $start = new DateTimeImmutable('first day of -5 months 00:00:00');
        $startStr = $start->format('Y-m-d 00:00:00');

        $fetchMonthMap = function (string $sql) use ($pdo, $startStr): array {
            $st = $pdo->prepare($sql);
            $st->execute([$startStr]);
            $map = [];
            foreach ($st->fetchAll() as $r) $map[(string)$r['ym']] = (int)$r['n'];
            return $map;
        };

        $lMap = $fetchMonthMap("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS n FROM lost_reports  WHERE created_at >= ? GROUP BY ym");
        $fMap = $fetchMonthMap("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS n FROM found_reports WHERE created_at >= ? GROUP BY ym");
        $rMapL = $fetchMonthMap("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS n FROM lost_reports  WHERE status = 'reunited' AND created_at >= ? GROUP BY ym");
        $rMapF = $fetchMonthMap("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS n FROM found_reports WHERE status = 'reunited' AND created_at >= ? GROUP BY ym");

        $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        for ($i = 0; $i < 6; $i++) {
            $d = $start->modify("+$i months");
            $k = $d->format('Y-m');
            $labels[]   = $bulan[(int)$d->format('n') - 1] . ' ' . $d->format('Y');
            $lost[]     = $lMap[$k] ?? 0;
            $found[]    = $fMap[$k] ?? 0;
            $reunited[] = ($rMapL[$k] ?? 0) + ($rMapF[$k] ?? 0);
        }
        return ['range' => $range, 'labels' => $labels, 'lost' => $lost, 'found' => $found, 'reunited' => $reunited];
    }

    $days = match ($range) { '7d' => 7, '30d' => 30, default => 14 };
    $today = new DateTimeImmutable('today');
    $start = $today->modify('-' . ($days - 1) . ' days');
    $startStr = $start->format('Y-m-d 00:00:00');

    $fetchDayMap = function (string $sql) use ($pdo, $startStr): array {
        $st = $pdo->prepare($sql);
        $st->execute([$startStr]);
        $map = [];
        foreach ($st->fetchAll() as $r) $map[(string)$r['dt']] = (int)$r['n'];
        return $map;
    };

    $lMap  = $fetchDayMap('SELECT DATE(created_at) AS dt, COUNT(*) AS n FROM lost_reports  WHERE created_at >= ? GROUP BY dt');
    $fMap  = $fetchDayMap('SELECT DATE(created_at) AS dt, COUNT(*) AS n FROM found_reports WHERE created_at >= ? GROUP BY dt');
    $rMapL = $fetchDayMap("SELECT DATE(created_at) AS dt, COUNT(*) AS n FROM lost_reports  WHERE status = 'reunited' AND created_at >= ? GROUP BY dt");
    $rMapF = $fetchDayMap("SELECT DATE(created_at) AS dt, COUNT(*) AS n FROM found_reports WHERE status = 'reunited' AND created_at >= ? GROUP BY dt");

    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    for ($i = 0; $i < $days; $i++) {
        $d = $start->modify("+$i days");
        $k = $d->format('Y-m-d');
        $labels[]   = $d->format('j') . ' ' . $bulan[(int)$d->format('n') - 1];
        $lost[]     = $lMap[$k] ?? 0;
        $found[]    = $fMap[$k] ?? 0;
        $reunited[] = ($rMapL[$k] ?? 0) + ($rMapF[$k] ?? 0);
    }
    return ['range' => $range, 'labels' => $labels, 'lost' => $lost, 'found' => $found, 'reunited' => $reunited];
}

function admin_category_distribution(): array
{
    return db()->query(
        "SELECT c.id, c.name, c.slug, c.icon,
                (SELECT COUNT(*) FROM lost_reports  l WHERE l.category_id = c.id) AS lost_count,
                (SELECT COUNT(*) FROM found_reports f WHERE f.category_id = c.id) AS found_count,
                (SELECT COUNT(*) FROM lost_reports  l WHERE l.category_id = c.id AND l.status = 'reunited')
              + (SELECT COUNT(*) FROM found_reports f WHERE f.category_id = c.id AND f.status = 'reunited') AS reunited_count
         FROM categories c
         ORDER BY (lost_count + found_count) DESC, c.id ASC"
    )->fetchAll();
}

function admin_unverified_reports(int $limit = 6): array
{
    if (!schema_has_report_verification()) return [];
    $st = db()->prepare(
        "SELECT * FROM (
            (SELECT 'lost' AS type, r.id, r.tracking_code, r.title, r.status, r.location_lost AS location,
                    r.created_at, c.name AS category_name, c.icon AS category_icon,
                    COALESCE(u.name, r.reporter_name) AS owner_name
             FROM lost_reports r JOIN categories c ON c.id = r.category_id LEFT JOIN users u ON u.id = r.user_id
             WHERE r.is_verified = 0 AND r.status <> 'closed')
            UNION ALL
            (SELECT 'found' AS type, r.id, r.tracking_code, r.title, r.status, r.location_found AS location,
                    r.created_at, c.name AS category_name, c.icon AS category_icon,
                    COALESCE(u.name, r.reporter_name) AS owner_name
             FROM found_reports r JOIN categories c ON c.id = r.category_id LEFT JOIN users u ON u.id = r.user_id
             WHERE r.is_verified = 0 AND r.status <> 'closed')
         ) t ORDER BY created_at DESC LIMIT ?"
    );
    $st->bindValue(1, $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function admin_list_categories(): array
{
    return db()->query(
        "SELECT c.id, c.name, c.slug, c.icon, c.created_at,
                (SELECT COUNT(*) FROM lost_reports  l WHERE l.category_id = c.id) AS lost_count,
                (SELECT COUNT(*) FROM found_reports f WHERE f.category_id = c.id) AS found_count
         FROM categories c
         ORDER BY c.id ASC"
    )->fetchAll();
}

function admin_slugify(string $name): string
{
    $s = strtolower(trim($name));
    $s = (string)preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-');
}

function admin_save_category(?int $id, string $name, string $slug, string $icon): array
{
    if (!is_admin()) return ['ok' => false, 'message' => 'Akses ditolak.'];
    $pdo  = db();
    $name = normalize_spaces($name);
    $icon = trim($icon);
    $slug = admin_slugify($slug !== '' ? $slug : $name);

    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        return ['ok' => false, 'message' => 'Nama kategori harus 2-80 karakter.'];
    }
    if ($slug === '' || strlen($slug) > 90 || !preg_match('/^[a-z0-9\-]+$/', $slug)) {
        return ['ok' => false, 'message' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.'];
    }
    if (mb_strlen($icon) > 10) {
        return ['ok' => false, 'message' => 'Ikon maksimal 10 karakter (gunakan 1 emoji).'];
    }
    if ($icon === '') $icon = '📦';

    try {
        if ($id !== null && $id > 0) {
            $st = $pdo->prepare('SELECT id, name, slug, icon FROM categories WHERE id = ?');
            $st->execute([$id]);
            $old = $st->fetch();
            if (!$old) return ['ok' => false, 'message' => 'Kategori tidak ditemukan.'];

            $dup = $pdo->prepare('SELECT id FROM categories WHERE (name = ? OR slug = ?) AND id <> ? LIMIT 1');
            $dup->execute([$name, $slug, $id]);
            if ($dup->fetchColumn()) {
                return ['ok' => false, 'message' => 'Nama atau slug kategori sudah digunakan.'];
            }

            $pdo->prepare('UPDATE categories SET name = ?, slug = ?, icon = ? WHERE id = ?')
                ->execute([$name, $slug, $icon, $id]);
            admin_log($pdo, 'category_update', 'categories', $id, "Kategori '{$old['name']}' diubah menjadi '$icon $name' ($slug)");
            return ['ok' => true, 'message' => "Kategori \"$name\" berhasil diperbarui."];
        }

        $dup = $pdo->prepare('SELECT id FROM categories WHERE name = ? OR slug = ? LIMIT 1');
        $dup->execute([$name, $slug]);
        if ($dup->fetchColumn()) {
            return ['ok' => false, 'message' => 'Nama atau slug kategori sudah ada.'];
        }

        $pdo->prepare('INSERT INTO categories (name, slug, icon) VALUES (?,?,?)')
            ->execute([$name, $slug, $icon]);
        $newId = (int)$pdo->lastInsertId();
        admin_log($pdo, 'category_create', 'categories', $newId, "Menambahkan kategori '$icon $name' ($slug)");
        return ['ok' => true, 'message' => "Kategori \"$name\" berhasil ditambahkan."];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') return ['ok' => false, 'message' => 'Nama atau slug kategori sudah terdaftar.'];
        error_log('admin_save_category: ' . $e->getMessage());
        return ['ok' => false, 'message' => 'Gagal menyimpan kategori.'];
    }
}

function admin_delete_category(int $id): array
{
    if (!is_admin()) return ['ok' => false, 'message' => 'Akses ditolak.'];
    if ($id < 1) return ['ok' => false, 'message' => 'Kategori tidak valid.'];

    $pdo = db();
    $st = $pdo->prepare('SELECT id, name, slug FROM categories WHERE id = ?');
    $st->execute([$id]);
    $cat = $st->fetch();
    if (!$cat) return ['ok' => false, 'message' => 'Kategori tidak ditemukan.'];

    $stL = $pdo->prepare('SELECT COUNT(*) FROM lost_reports WHERE category_id = ?');
    $stL->execute([$id]);
    $usedLost = (int)$stL->fetchColumn();
    $stF = $pdo->prepare('SELECT COUNT(*) FROM found_reports WHERE category_id = ?');
    $stF->execute([$id]);
    $usedFound = (int)$stF->fetchColumn();
    if ($usedLost + $usedFound > 0) {
        return ['ok' => false, 'message' => "Kategori \"{$cat['name']}\" masih digunakan oleh " . ($usedLost + $usedFound) . ' laporan. Pindahkan laporan terkait terlebih dahulu.'];
    }

    $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    admin_log($pdo, 'category_delete', 'categories', $id, "Menghapus kategori '{$cat['name']}' ({$cat['slug']})");
    return ['ok' => true, 'message' => "Kategori \"{$cat['name']}\" berhasil dihapus."];
}

function admin_log_meta(string $action): array
{
    return match ($action) {
        'user_activate'      => ['Aktifkan Pengguna',      'bi-person-check',       'green'],
        'user_deactivate'    => ['Nonaktifkan Pengguna',   'bi-person-slash',       'red'],
        'user_make_admin'    => ['Promosi Admin',          'bi-shield-plus',        'blue'],
        'user_make_user'     => ['Turunkan ke Pengguna',   'bi-person',             'amber'],
        'report_verify'      => ['Verifikasi Laporan',     'bi-patch-check',        'green'],
        'report_unverify'    => ['Batal Verifikasi',       'bi-patch-exclamation',  'amber'],
        'report_status'      => ['Ubah Status Laporan',    'bi-arrow-repeat',       'cyan'],
        'report_update'      => ['Edit Laporan',           'bi-pencil-square',      'blue'],
        'report_delete'      => ['Hapus Laporan',          'bi-trash',              'red'],
        'report_delete_fake' => ['Hapus Laporan Palsu',    'bi-shield-x',           'red'],
        'category_create'    => ['Tambah Kategori',        'bi-folder-plus',        'blue'],
        'category_update'    => ['Edit Kategori',          'bi-folder2',            'cyan'],
        'category_delete'    => ['Hapus Kategori',         'bi-folder-minus',       'red'],
        'match_confirm'      => ['Konfirmasi Kecocokan',   'bi-check2-circle',      'green'],
        'match_reject'       => ['Tolak Kecocokan',        'bi-x-circle',           'amber'],
        'match_rerun'        => ['Pencocokan Ulang',       'bi-stars',              'blue'],
        default              => [ucfirst(str_replace('_', ' ', $action)), 'bi-activity', 'gray'],
    };
}

function admin_recent_logs(int $limit = 10): array
{
    $st = db()->prepare(
        'SELECT l.id, l.action, l.target_table, l.target_id, l.details, l.ip_address, l.created_at,
                u.name AS admin_name, u.avatar AS admin_avatar
         FROM admin_logs l
         LEFT JOIN users u ON u.id = l.admin_id
         ORDER BY l.id DESC LIMIT ?'
    );
    $st->bindValue(1, $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function admin_log_where(array $f): array
{
    $sql = ' WHERE 1=1';
    $p = [];
    if (!empty($f['action'])) {
        $sql .= ' AND l.action = ?';
        $p[] = (string)$f['action'];
    }
    if (!empty($f['admin_id']) && (int)$f['admin_id'] > 0) {
        $sql .= ' AND l.admin_id = ?';
        $p[] = (int)$f['admin_id'];
    }
    if (!empty($f['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$f['date_from'])) {
        $sql .= ' AND l.created_at >= ?';
        $p[] = $f['date_from'] . ' 00:00:00';
    }
    if (!empty($f['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$f['date_to'])) {
        $sql .= ' AND l.created_at <= ?';
        $p[] = $f['date_to'] . ' 23:59:59';
    }
    if (isset($f['q']) && $f['q'] !== '') {
        $like = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], (string)$f['q']) . '%';
        $sql .= " AND (l.details LIKE ? ESCAPE '|' OR l.action LIKE ? ESCAPE '|' OR l.target_table LIKE ? ESCAPE '|' OR l.ip_address LIKE ? ESCAPE '|' OR u.name LIKE ? ESCAPE '|')";
        array_push($p, $like, $like, $like, $like, $like);
    }
    return [$sql, $p];
}

function admin_count_logs(array $f): int
{
    [$w, $p] = admin_log_where($f);
    $st = db()->prepare('SELECT COUNT(*) FROM admin_logs l LEFT JOIN users u ON u.id = l.admin_id' . $w);
    foreach ($p as $i => $v) $st->bindValue($i + 1, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    $st->execute();
    return (int)$st->fetchColumn();
}

function admin_list_logs(array $f, int $limit, int $offset): array
{
    [$w, $p] = admin_log_where($f);
    $st = db()->prepare(
        'SELECT l.id, l.admin_id, l.action, l.target_table, l.target_id, l.details, l.ip_address, l.user_agent, l.created_at,
                u.name AS admin_name, u.email AS admin_email, u.avatar AS admin_avatar
         FROM admin_logs l
         LEFT JOIN users u ON u.id = l.admin_id'
        . $w . ' ORDER BY l.id DESC LIMIT ? OFFSET ?'
    );
    foreach ($p as $i => $v) $st->bindValue($i + 1, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    $st->bindValue(count($p) + 1, $limit, PDO::PARAM_INT);
    $st->bindValue(count($p) + 2, $offset, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function admin_log_actions(): array
{
    return db()->query('SELECT DISTINCT action FROM admin_logs ORDER BY action ASC')->fetchAll(PDO::FETCH_COLUMN);
}

function admin_list_admins(): array
{
    return db()->query("SELECT id, name, email FROM users WHERE role = 'admin' ORDER BY name ASC")->fetchAll();
}
