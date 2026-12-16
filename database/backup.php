<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Hanya bisa dijalankan dari CLI.');
}

require_once __DIR__ . '/../config/database.php';

$dir = __DIR__ . '/backups';
if (!is_dir($dir) && !mkdir($dir, 0750, true)) {
    fwrite(STDERR, "Gagal membuat folder backup: $dir\n");
    exit(1);
}

$ht = $dir . '/.htaccess';
if (!is_file($ht)) {
    file_put_contents($ht, "Require all denied\n");
}

$pdo  = db();
$file = $dir . '/' . DB_NAME . '_' . date('Y-m-d_His') . '.sql';
$fp   = fopen($file, 'wb');
if (!$fp) {
    fwrite(STDERR, "Gagal menulis file: $file\n");
    exit(1);
}

fwrite($fp, "-- Temuvaro Database Backup\n");
fwrite($fp, "-- Database: " . DB_NAME . "\n");
fwrite($fp, "-- Generated: " . date('Y-m-d H:i:s T') . "\n\n");
fwrite($fp, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
    $ddl = $create['Create Table'] ?? '';
    fwrite($fp, "-- ----------------------------\n");
    fwrite($fp, "-- Table: $table\n");
    fwrite($fp, "-- ----------------------------\n");
    fwrite($fp, "DROP TABLE IF EXISTS `$table`;\n");
    fwrite($fp, $ddl . ";\n\n");

    $st = $pdo->query("SELECT * FROM `$table`");
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $cols = array_map(fn($c) => "`$c`", array_keys($row));
        $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($row));
        fwrite($fp, "INSERT INTO `$table` (" . implode(',', $cols) . ') VALUES (' . implode(',', $vals) . ");\n");
    }
    fwrite($fp, "\n");
}

fwrite($fp, "SET FOREIGN_KEY_CHECKS = 1;\n");
fclose($fp);

echo "Backup selesai: $file (" . number_format((int)filesize($file)) . " bytes)\n";
