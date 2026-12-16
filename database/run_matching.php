<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Hanya bisa dijalankan dari CLI.'); }
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/matching.php';
\KLJKK
$notify = !in_array('--silent', $argv, true);
$t0 = microtime(true);
$r = match_run_all(5000, $notify);
printf("Selesai %.2f dtk: %d laporan dinilai, %d rekomendasi (%d baru), %d notifikasi%s.\n",
    microtime(true) - $t0, $r['reports'], $r['matches'], $r['new'], $r['notified'], $notify ? '' : ' (dinonaktifkan)');
