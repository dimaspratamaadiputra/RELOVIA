<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

const NOTIF_TYPES = ['match', 'status', 'report', 'system'];

function notif_type_meta(string $type): array
{
    return match ($type) {
        'match'  => ['Kecocokan', 'bi-link-45deg',        'cyan'],
        'status' => ['Status',    'bi-arrow-repeat',      'blue'],
        'report' => ['Laporan',   'bi-file-earmark-text', 'green'],
        default  => ['Sistem',    'bi-bell',              'gray'],
    };
}

function notify_user(int $userId, string $type, string $title, string $message, ?string $link = null, ?string $dedupeKey = null): bool
{
    if ($userId < 1) return false;
    $type = in_array($type, NOTIF_TYPES, true) ? $type : 'system';
    $link = $link !== null && safe_next_path($link) ? $link : null;
    try {
        db()->prepare('INSERT INTO notifications (user_id, type, title, message, link, dedupe_key) VALUES (?,?,?,?,?,?)')
            ->execute([$userId, $type, mb_substr($title, 0, 150), mb_substr($message, 0, 500), $link,
                       $dedupeKey !== null ? substr($dedupeKey, 0, 120) : null]);
        return true;
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') return false;
        error_log('notify_user: ' . $e->getMessage());
        return false;
    }
}

function notify_admins(string $type, string $title, string $message, ?string $link, string $dedupeKey, ?int $exceptUserId = null): int
{
    $ids = db()->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
    $n = 0;
    foreach ($ids as $aid) {
        if ($exceptUserId !== null && (int)$aid === $exceptUserId) continue;
        if (notify_user((int)$aid, $type, $title, $message, $link, $dedupeKey)) $n++;
    }
    return $n;
}

function notif_unread_count(int $userId): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}

function notif_where(array $f): array
{
    $sql = ' WHERE user_id = ?';
    $p = [(int)$f['user_id']];
    if (!empty($f['unread'])) $sql .= ' AND is_read = 0';
    if (!empty($f['type']) && in_array($f['type'], NOTIF_TYPES, true)) { $sql .= ' AND type = ?'; $p[] = $f['type']; }
    return [$sql, $p];
}

function notif_count(array $f): int
{
    [$w, $p] = notif_where($f);
    $st = db()->prepare('SELECT COUNT(*) FROM notifications' . $w);
    $st->execute($p);
    return (int)$st->fetchColumn();
}

function notif_fetch(array $f, int $limit, int $offset = 0): array
{
    [$w, $p] = notif_where($f);
    $st = db()->prepare('SELECT id, type, title, message, link, is_read, created_at FROM notifications' . $w . ' ORDER BY id DESC LIMIT ? OFFSET ?');
    foreach ($p as $i => $v) $st->bindValue($i + 1, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    $st->bindValue(count($p) + 1, $limit, PDO::PARAM_INT);
    $st->bindValue(count($p) + 2, $offset, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function notif_get(int $userId, int $id): ?array
{
    $st = db()->prepare('SELECT id, type, title, message, link, is_read, created_at FROM notifications WHERE id = ? AND user_id = ?');
    $st->execute([$id, $userId]);
    return $st->fetch() ?: null;
}

function notif_mark_read(int $userId, int $id): bool
{
    $st = db()->prepare('UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ? AND is_read = 0');
    $st->execute([$id, $userId]);
    return $st->rowCount() > 0;
}

function notif_mark_all_read(int $userId): int
{
    $st = db()->prepare('UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0');
    $st->execute([$userId]);
    return $st->rowCount();
}

function notif_prune(): void
{
    if (random_int(1, 100) !== 1) return;
    try {
        $st = db()->prepare('DELETE FROM notifications WHERE is_read = 1 AND created_at < (NOW() - INTERVAL ? DAY)');
        $st->bindValue(1, NOTIF_RETENTION_DAYS, PDO::PARAM_INT);
        $st->execute();
    } catch (Throwable $e) {
        error_log('notif_prune: ' . $e->getMessage());
    }
}

function notif_format(array $n): array
{
    [$label, $icon, $color] = notif_type_meta($n['type']);
    return [
        'id'         => (int)$n['id'],
        'type'       => $n['type'],
        'type_label' => $label,
        'icon'       => $icon,
        'color'      => $color,
        'title'      => $n['title'],
        'message'    => $n['message'],
        'url'        => url('account/notifications.php?open=' . (int)$n['id']),
        'is_read'    => (bool)(int)$n['is_read'],
        'time_ago'   => time_ago($n['created_at']),
        'created_at' => $n['created_at'],
    ];
}
