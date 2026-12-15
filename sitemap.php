<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/xml; charset=utf-8');

$scheme = is_https() ? 'https' : 'http';
$host   = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
$origin = $scheme . '://' . $host;

$urls = [
    ['loc' => $origin . url('index.php'),      'priority' => '1.0', 'changefreq' => 'hourly'],
    ['loc' => $origin . url('browse.php'),     'priority' => '0.9', 'changefreq' => 'hourly'],
    ['loc' => $origin . url('pages/track.php'),'priority' => '0.7', 'changefreq' => 'daily'],
];

$rows = db()->query(
    "(SELECT 'lost' AS type, id, updated_at FROM lost_reports WHERE status <> 'closed' ORDER BY id DESC LIMIT 200)
     UNION ALL
     (SELECT 'found' AS type, id, updated_at FROM found_reports WHERE status <> 'closed' ORDER BY id DESC LIMIT 200)"
)->fetchAll();

foreach ($rows as $r) {
    $urls[] = [
        'loc'        => $origin . url('item.php?type=' . $r['type'] . '&id=' . (int)$r['id']),
        'lastmod'    => date('c', strtotime((string)$r['updated_at']) ?: time()),
        'priority'   => '0.6',
        'changefreq' => 'daily',
    ];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
    if (!empty($u['lastmod'])) echo '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1, 'UTF-8') . "</lastmod>\n";
    echo '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
    echo '    <priority>' . $u['priority'] . "</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
