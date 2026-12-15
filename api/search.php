<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$q = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($q) < 2 || mb_strlen($q) > 60) {
    echo json_encode(['results' => []]);
    exit;
}

try {
    $rows = fetch_reports(['q' => $q, 'type' => valid_type($_GET['type'] ?? null)], 6, 0);
} catch (Throwable $e) {
    error_log('search api: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Terjadi kesalahan pada server.']);
    exit;
}

echo json_encode([
    'results' => array_map(static fn(array $r): array => [
        'type'     => $r['type'],
        'id'       => (int)$r['id'],
        'title'    => $r['title'],
        'category' => $r['category_name'],
        'icon'     => $r['category_icon'],
        'location' => $r['location'],
        'image'    => item_image_url($r),
        'url'      => url('item.php?type=' . $r['type'] . '&id=' . (int)$r['id']),
    ], $rows),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
