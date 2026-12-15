<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/security.php';

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = ROOT_PATH . '/assets/' . $path;
    return url('assets/' . $path) . '?v=' . (is_file($file) ? filemtime($file) : 1);
}

function valid_type(?string $type): ?string
{
    return in_array($type, ['lost', 'found'], true) ? $type : null;
}

function type_label(string $type): string
{
    return $type === 'lost' ? 'Hilang' : 'Ditemukan';
}

function status_info(string $type, string $status): array
{
    return match ($status) {
        'reunited' => ['COMPLETED', 'success'],
        'matched'  => ['MATCHED', 'warn'],
        'closed'   => ['CLOSED', 'muted'],
        default    => $type === 'lost' ? ['LOST', 'primary'] : ['FOUND', 'info'],
    };
}

function status_options(string $type, array $allowed): array
{
    $out = [];
    foreach ($allowed as $s) $out[$s] = status_info($type, $s)[0];
    return $out;
}

function wa_normalize(?string $raw): ?string
{
    $d = preg_replace('/\D/', '', (string)$raw);
    if ($d === '') return null;
    if (str_starts_with($d, '0')) $d = '62' . substr($d, 1);
    if (str_starts_with($d, '620')) $d = '62' . substr($d, 3);
    return preg_match('/^[1-9][0-9]{8,14}$/', $d) ? $d : null;
}

function phone_display(?string $normalized): string
{
    $d = (string)$normalized;
    if ($d === '') return '';
    return str_starts_with($d, '62') ? '0' . substr($d, 2) : '+' . $d;
}

function format_date_id(?string $date): string
{
    $ts = $date ? strtotime($date) : false;
    if ($ts === false) return '-';
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

function time_ago(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) return '-';
    $diff = time() - $ts;
    if ($diff < 60)     return 'baru saja';
    if ($diff < 3600)   return floor($diff / 60) . ' menit lalu';
    if ($diff < 86400)  return floor($diff / 3600) . ' jam lalu';
    if ($diff < 604800) return floor($diff / 86400) . ' hari lalu';
    return format_date_id($datetime);
}

function excerpt(?string $text, int $len = 90): string
{
    $text = trim(preg_replace('/\s+/', ' ', (string)$text));
    return mb_strlen($text) > $len ? rtrim(mb_substr($text, 0, $len - 1)) . '…' : $text;
}

function first_name(?string $name): string
{
    $parts = preg_split('/\s+/', trim((string)$name));
    return $parts[0] !== '' ? $parts[0] : 'Anonim';
}

function item_image_url(array $r): ?string
{
    $img = (string)($r['image'] ?? '');
    if ($img === '' || !preg_match('/^[A-Za-z0-9._-]+$/', $img)) return null;
    return url('uploads/' . $r['type'] . '/' . $img);
}

function gradient_index(?string $slug): int
{
    return crc32((string)$slug) % 4;
}

function get_stats(): array
{
    $row = db()->query(
        "SELECT
           (SELECT COUNT(*) FROM lost_reports)  AS lost,
           (SELECT COUNT(*) FROM found_reports) AS found,
           (SELECT COUNT(*) FROM lost_reports WHERE status = 'reunited') AS reunited,
           (SELECT COUNT(*) FROM users WHERE is_active = 1) AS users"
    )->fetch();
    return array_map('intval', $row);
}

function get_categories(): array
{
    return db()->query(
        "SELECT c.id, c.name, c.slug, c.icon,
                (SELECT COUNT(*) FROM lost_reports  l WHERE l.category_id = c.id AND l.status <> 'closed')
              + (SELECT COUNT(*) FROM found_reports f WHERE f.category_id = c.id AND f.status <> 'closed') AS total
         FROM categories c ORDER BY c.id"
    )->fetchAll();
}

function report_branch(string $type, array $f): array
{
    [$table, $loc, $dt] = $type === 'lost'
        ? ['lost_reports', 'location_lost', 'date_lost']
        : ['found_reports', 'location_found', 'date_found'];

    $sql = "SELECT '$type' AS type, r.id, r.title, r.description, r.color, r.brand,
                   r.$loc AS location, r.$dt AS event_date, r.image, r.status, r.created_at,
                   c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon
            FROM $table r JOIN categories c ON c.id = r.category_id
            WHERE r.status <> 'closed'";
    $params = [];

    if (!empty($f['cat'])) {
        $sql .= ' AND c.slug = ?';
        $params[] = (string)$f['cat'];
    }
    if (isset($f['loc']) && $f['loc'] !== '') {
        $sql .= " AND r.$loc LIKE ? ESCAPE '|'";
        $params[] = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], (string)$f['loc']) . '%';
    }
    if (!empty($f['status']) && in_array($f['status'], ['open', 'matched', 'reunited'], true)) {
        $sql .= ' AND r.status = ?';
        $params[] = $f['status'];
    }
    if (isset($f['q']) && $f['q'] !== '') {
        $like = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], (string)$f['q']) . '%';
        $cols = ['r.title', 'r.description', "r.$loc", 'r.color', 'r.brand', 'c.name'];
        $sql .= ' AND (' . implode(' OR ', array_map(fn($c) => "$c LIKE ? ESCAPE '|'", $cols)) . ')';
        foreach ($cols as $_) $params[] = $like;
    }
    return [$sql, $params];
}

function report_union(array $f): array
{
    $only  = valid_type($f['type'] ?? null);
    $types = $only ? [$only] : ['lost', 'found'];
    $parts = [];
    $params = [];
    foreach ($types as $t) {
        [$s, $p] = report_branch($t, $f);
        $parts[] = '(' . $s . ')';
        array_push($params, ...$p);
    }
    return [implode(' UNION ALL ', $parts), $params];
}

function fetch_reports(array $f = [], int $limit = 12, int $offset = 0): array
{
    [$union, $params] = report_union($f);
    $dir = (($f['sort'] ?? 'new') === 'old') ? 'ASC' : 'DESC';
    $st  = db()->prepare("SELECT * FROM ($union) u ORDER BY created_at $dir, id $dir LIMIT ? OFFSET ?");
    foreach ($params as $i => $v) {
        $st->bindValue($i + 1, $v);
    }
    $st->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
    $st->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function count_reports(array $f = []): int
{
    [$union, $params] = report_union($f);
    $st = db()->prepare("SELECT COUNT(*) FROM ($union) u");
    $st->execute($params);
    return (int)$st->fetchColumn();
}

function schema_has_report_verification(): bool
{
    static $has = null;
    if ($has !== null) return $has;
    try {
        $st = db()->prepare(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN ('lost_reports','found_reports') AND COLUMN_NAME = 'is_verified'"
        );
        $st->execute([DB_NAME]);
        $has = ((int)$st->fetchColumn()) === 2;
    } catch (Throwable $e) {
        $has = false;
    }
    return $has;
}

function get_report(string $type, int $id): ?array
{
    if (!valid_type($type) || $id < 1) return null;
    [$table, $loc, $dt, $store, $time] = $type === 'lost'
        ? ['lost_reports', 'location_lost', 'date_lost', 'NULL', 'r.time_lost']
        : ['found_reports', 'location_found', 'date_found', 'r.storage_location', 'NULL'];
    $verCols = schema_has_report_verification()
        ? 'r.is_verified, r.verified_at, r.verified_by,'
        : '0 AS is_verified, NULL AS verified_at, NULL AS verified_by,';

    $st = db()->prepare(
        "SELECT '$type' AS type, r.id, r.user_id, r.tracking_code, r.title, r.description, r.color, r.brand,
                r.$loc AS location, r.$dt AS event_date, $time AS event_time, $store AS storage_location,
                r.image, r.status, $verCols r.reporter_name, r.reporter_contact, r.created_at, r.updated_at,
                r.category_id, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon
         FROM $table r JOIN categories c ON c.id = r.category_id
         WHERE r.id = ? LIMIT 1"
    );
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) return null;
    $row['has_wa'] = wa_normalize($row['reporter_contact']) !== null;
    unset($row['reporter_contact']);
    $row['user_id'] = $row['user_id'] !== null ? (int)$row['user_id'] : null;
    $row['is_verified'] = (int)($row['is_verified'] ?? 0);
    return $row;
}

function get_locations(int $limit = 60): array
{
    $st = db()->prepare(
        "SELECT loc FROM (
            SELECT location_lost AS loc, created_at FROM lost_reports  WHERE status <> 'closed'
            UNION ALL
            SELECT location_found AS loc, created_at FROM found_reports WHERE status <> 'closed'
         ) t GROUP BY loc ORDER BY COUNT(*) DESC, MAX(created_at) DESC LIMIT ?"
    );
    $st->bindValue(1, $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

function get_similar(array $r, int $limit = 3): array
{
    return fetch_reports([
        'type' => $r['type'] === 'lost' ? 'found' : 'lost',
        'cat'  => $r['category_slug'],
    ], $limit, 0);
}

function role_label(string $role): string
{
    return $role === 'admin' ? 'Admin' : 'Pengguna';
}

function format_datetime_id(?string $dt): string
{
    $ts = $dt ? strtotime($dt) : false;
    return $ts === false ? '-' : format_date_id($dt) . ', ' . date('H:i', $ts);
}

function user_initials(?string $name): string
{
    $parts = preg_split('/\s+/u', trim((string)$name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $ini = '';
    foreach (array_slice($parts, 0, 2) as $p) $ini .= mb_strtoupper(mb_substr($p, 0, 1));
    return $ini !== '' ? $ini : '?';
}

function avatar_url(?array $user): ?string
{
    $f = (string)($user['avatar'] ?? '');
    return preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $f) ? url('uploads/avatars/' . $f) : null;
}

function avatar_html(?array $user, int $size = 40, string $extra = ''): string
{
    $style = 'width:' . $size . 'px;height:' . $size . 'px;font-size:' . round($size * 0.38) . 'px';
    $url = avatar_url($user);
    if ($url) {
        return '<span class="avatar ' . e($extra) . '" style="' . $style . '"><img src="' . e($url) . '" alt=""></span>';
    }
    return '<span class="avatar avatar-initials ' . e($extra) . '" style="' . $style . '" aria-hidden="true">'
         . e(user_initials($user['name'] ?? '')) . '</span>';
}

function old(array $data, string $key): string
{
    return e((string)($data[$key] ?? ''));
}

function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<div class="invalid-feedback d-block">' . e($errors[$key]) . '</div>' : '';
}
