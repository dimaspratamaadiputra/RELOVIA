<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/notifications.php';

const MATCH_WEIGHTS = ['title' => 30, 'category' => 20, 'description' => 20, 'location' => 15, 'date' => 15];

function match_table(string $type): string
{
    return $type === 'lost' ? 'lost_reports' : 'found_reports';
}

function match_stopwords(): array
{
    static $set = null;
    if ($set === null) {
        $words = 'yang dan di ke dari pada untuk dengan ini itu saya aku kami kita ada adalah atau juga karena sebuah satu oleh dalam
            telah sudah akan saat ketika bisa dapat tidak bukan ya nya lah kah pun para sang si se sedang masih lagi lalu agar supaya
            jika kalau maka sehingga tetapi tapi namun sambil serta hilang ditemukan kehilangan menemukan tertinggal terjatuh jatuh
            ketinggalan lupa barang benda milik punya berwarna warna berisi isi sekitar sangat banyak beberapa seperti kira pagi siang
            sore malam tadi kemarin hari ada the a an of in on at is to for and or ketemu nemu';
        $set = array_flip(preg_split('/\s+/', trim($words)));
    }
    return $set;
}

function match_location_stopwords(): array
{
    return array_flip(['gedung', 'lantai', 'lt', 'ruang', 'area', 'depan', 'belakang', 'dekat', 'samping', 'sebelah', 'kampus', 'di', 'dekat']);
}

function match_phrases(): array
{
    return [
        'jam tangan' => 'jam', 'kartu mahasiswa' => 'ktm', 'kartu tanda mahasiswa' => 'ktm', 'sepeda motor' => 'motor',
        'biru dongker' => 'navy', 'abu abu' => 'abu', 'power bank' => 'powerbank', 'tempat pensil' => 'pensil',
        'kotak pensil' => 'pensil', 'flash disk' => 'flashdisk', 'flash drive' => 'flashdisk', 'id card' => 'ktm',
    ];
}

function match_synonyms(): array
{
    static $map = null;
    if ($map === null) {
        $groups = [
            'ponsel'    => ['hp', 'handphone', 'ponsel', 'smartphone', 'telepon', 'gawai', 'phone'],
            'laptop'    => ['laptop', 'notebook', 'netbook', 'chromebook'],
            'dompet'    => ['dompet', 'wallet'],
            'kunci'     => ['kunci', 'key', 'keys'],
            'jaket'     => ['jaket', 'hoodie', 'sweater', 'switer', 'jacket', 'cardigan'],
            'tas'       => ['tas', 'ransel', 'backpack', 'bag', 'totebag'],
            'helm'      => ['helm', 'helmet'],
            'payung'    => ['payung', 'umbrella'],
            'botol'     => ['botol', 'tumbler', 'tumblr', 'termos'],
            'earphone'  => ['earphone', 'earbuds', 'earbud', 'airpods', 'headset', 'headphone', 'tws', 'airpod'],
            'charger'   => ['charger', 'cas', 'adaptor', 'adapter'],
            'kacamata'  => ['kacamata', 'glasses', 'spectacles'],
            'ktm'       => ['ktm'],
            'hitam'     => ['hitam', 'black'], 'putih' => ['putih', 'white'], 'biru' => ['biru', 'blue'],
            'merah'     => ['merah', 'red'], 'hijau' => ['hijau', 'green'], 'kuning' => ['kuning', 'yellow'],
            'abu'       => ['abu', 'grey', 'gray'], 'cokelat' => ['cokelat', 'coklat', 'brown'],
            'oranye'    => ['oranye', 'jingga', 'orange'], 'ungu' => ['ungu', 'violet', 'purple'], 'pink' => ['pink', 'merahmuda'],
            'ekonomi'   => ['fe', 'ekonomi'], 'teknik' => ['ft', 'teknik'], 'hukum' => ['fh', 'hukum'], 'kedokteran' => ['fk', 'kedokteran'],
            'perpustakaan' => ['perpus', 'perpustakaan', 'library'],
            'musholla'  => ['musholla', 'mushola', 'mushalla', 'masjid'],
            'parkir'    => ['parkir', 'parkiran'],
            'kantin'    => ['kantin', 'kafetaria', 'cafetaria', 'cafeteria'],
        ];
        $map = [];
        foreach ($groups as $canon => $words) foreach ($words as $w) $map[$w] = $canon;
    }
    return $map;
}

function match_tokens(?string $text, bool $location = false, int $max = 80): array
{
    $t = mb_strtolower(trim((string)$text));
    if ($t === '') return [];
    $t = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $t);
    $t = ' ' . trim((string)$t) . ' ';
    foreach (match_phrases() as $from => $to) $t = str_replace(" $from ", " $to ", $t);

    $stop = $location ? array_merge(match_stopwords(), match_location_stopwords()) : match_stopwords();
    $syn  = match_synonyms();
    $out  = [];
    foreach (preg_split('/\s+/', trim($t)) as $w) {
        if ($w === '') continue;
        if (strlen($w) > 5 && str_ends_with($w, 'nya')) $w = substr($w, 0, -3);
        if (isset($stop[$w])) continue;
        if (mb_strlen($w) < 2 && !ctype_digit($w)) continue;
        $out[$syn[$w] ?? $w] = true;
        if (count($out) >= $max) break;
    }
    return array_map('strval', array_keys($out));
}

function match_token_sim(string $a, string $b): float
{
    if ($a === $b) return 1.0;
    $la = strlen($a);
    $lb = strlen($b);
    if (min($la, $lb) < 4 || ctype_digit($a) || ctype_digit($b)) return 0.0;
    if (str_starts_with($a, $b) || str_starts_with($b, $a)) return 0.85;
    if (min($la, $lb) >= 5 && abs($la - $lb) <= 2) {
        $d = levenshtein($a, $b);
        if ($d <= (max($la, $lb) >= 9 ? 2 : 1)) return 0.8;
    }
    return 0.0;
}

function match_overlap(array $A, array $B): float
{
    if (!$A || !$B) return 0.0;
    $common = array_intersect($A, $B);
    $m  = (float)count($common);
    $ra = array_values(array_diff($A, $common));
    $rb = array_values(array_diff($B, $common));
    if ($ra && $rb) {
        $used = [];
        foreach ($ra as $a) {
            $best = 0.0;
            $bi = -1;
            foreach ($rb as $i => $b) {
                if (isset($used[$i])) continue;
                $s = match_token_sim($a, $b);
                if ($s > $best) { $best = $s; $bi = $i; }
            }
            if ($bi >= 0) { $used[$bi] = true; $m += $best; }
        }
    }
    return $m;
}

function match_prepare(array $r): array
{
    $title = match_tokens($r['title'] ?? '');
    $color = match_tokens($r['color'] ?? '');
    $brand = match_tokens($r['brand'] ?? '');
    $desc  = array_values(array_unique(array_merge($title, match_tokens($r['description'] ?? ''), $color, $brand)));
    return [
        'id'            => (int)$r['id'],
        'user_id'       => isset($r['user_id']) && $r['user_id'] !== null ? (int)$r['user_id'] : null,
        'date'          => (string)$r['event_date'],
        'category_id'   => (int)($r['category_id'] ?? 0),
        'category_slug' => (string)($r['category_slug'] ?? ''),
        't_title' => $title, 't_desc' => array_slice($desc, 0, 100), 't_color' => $color, 't_brand' => $brand,
        't_loc'   => match_tokens($r['location'] ?? '', true),
    ];
}

function match_set_similarity(array $A, array $B, float $containWeight, float $dice = 0.0): float
{
    if (!$A || !$B) return 0.0;
    $m = match_overlap($A, $B);
    $nA = count($A);
    $nB = count($B);
    $jaccard = $m / max(0.0001, $nA + $nB - $m);
    $contain = $m / min($nA, $nB);
    $d = (2 * $m) / ($nA + $nB);
    return min(1.0, max($jaccard, $containWeight * $contain, $dice * $d));
}

function match_date_factor(int $days): float
{
    return match (true) {
        $days < 0   => 0.8,
        $days <= 1  => 1.0,
        $days <= 3  => 0.9,
        $days <= 7  => 0.75,
        $days <= 14 => 0.5,
        $days <= 30 => 0.3,
        $days <= 60 => 0.15,
        default     => 0.05,
    };
}

function match_score(array $L, array $F): ?array
{
    $days = (int)round((strtotime($F['date']) - strtotime($L['date'])) / 86400);
    if ($days < -1 || $days > MATCH_WINDOW_DAYS) return null;

    $title = match_set_similarity($L['t_title'], $F['t_title'], 0.85);
    $desc  = match_set_similarity($L['t_desc'],  $F['t_desc'],  0.7, 1.0);
    if ($title < 0.25 && $desc < 0.25) return null;

    if ($L['t_brand'] && $F['t_brand']) {
        if (match_overlap($L['t_brand'], $F['t_brand']) > 0) $desc += 0.15;
    }
    if ($L['t_color'] && $F['t_color']) {
        $desc += match_overlap($L['t_color'], $F['t_color']) > 0 ? 0.10 : -0.10;
    }
    $desc = max(0.0, min(1.0, $desc));

    $cat = $L['category_id'] === $F['category_id'] ? 1.0
         : (($L['category_slug'] === 'lainnya' || $F['category_slug'] === 'lainnya') ? 0.4 : 0.0);
    $loc = match_set_similarity($L['t_loc'], $F['t_loc'], 0.9);
    $dat = match_date_factor($days);

    $pts = [
        'title'       => round(MATCH_WEIGHTS['title']       * $title, 1),
        'category'    => round(MATCH_WEIGHTS['category']    * $cat,   1),
        'description' => round(MATCH_WEIGHTS['description'] * $desc,  1),
        'location'    => round(MATCH_WEIGHTS['location']    * $loc,   1),
        'date'        => round(MATCH_WEIGHTS['date']        * $dat,   1),
    ];
    $score = round(array_sum($pts), 2);
    if ($score < MATCH_MIN_SCORE) return null;
    return ['score' => $score, 'detail' => $pts + ['days' => $days]];
}

function match_label(float $score): array
{
    if ($score >= MATCH_STRONG_SCORE) return ['Sangat mirip', 'strong'];
    if ($score >= MATCH_NOTIFY_SCORE) return ['Mirip', 'good'];
    return ['Mungkin cocok', 'maybe'];
}

function match_source_row(string $type, int $id): ?array
{
    if (!valid_type($type)) return null;
    [$loc, $dt] = $type === 'lost' ? ['location_lost', 'date_lost'] : ['location_found', 'date_found'];
    $st = db()->prepare("SELECT r.id, r.user_id, r.title, r.description, r.color, r.brand, r.$loc AS location, r.$dt AS event_date,
                                r.category_id, c.slug AS category_slug, r.status
                         FROM " . match_table($type) . " r JOIN categories c ON c.id = r.category_id WHERE r.id = ?");
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function match_candidates(string $type, array $src): array
{
    $other = $type === 'lost' ? 'found' : 'lost';
    [$loc, $dt] = $other === 'lost' ? ['location_lost', 'date_lost'] : ['location_found', 'date_found'];
    $d = new DateTimeImmutable((string)$src['event_date']);
    if ($type === 'lost') { $from = $d->modify('-1 day');                          $to = $d->modify('+' . MATCH_WINDOW_DAYS . ' days'); }
    else                  { $from = $d->modify('-' . MATCH_WINDOW_DAYS . ' days'); $to = $d->modify('+1 day'); }

    $sql = "SELECT r.id, r.user_id, r.title, r.description, r.color, r.brand, r.$loc AS location, r.$dt AS event_date,
                   r.category_id, c.slug AS category_slug, r.status
            FROM " . match_table($other) . " r JOIN categories c ON c.id = r.category_id
            WHERE r.status IN ('open','matched') AND r.$dt BETWEEN ? AND ?
              AND (r.category_id = ? OR c.slug = 'lainnya' OR ? = 'lainnya')";
    $p = [$from->format('Y-m-d'), $to->format('Y-m-d'), (int)$src['category_id'], (string)$src['category_slug']];
    if ($src['user_id'] !== null) { $sql .= ' AND (r.user_id IS NULL OR r.user_id <> ?)'; $p[] = (int)$src['user_id']; }
    $sql .= ' ORDER BY r.created_at DESC LIMIT ' . (int)MATCH_CANDIDATE_LIMIT;
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

function match_existing(string $type, int $id): array
{
    $col = $type === 'lost' ? 'lost_report_id' : 'found_report_id';
    $oth = $type === 'lost' ? 'found_report_id' : 'lost_report_id';
    $st = db()->prepare("SELECT id, $oth AS other_id, status, notified_at FROM report_matches WHERE $col = ?");
    $st->execute([$id]);
    $out = [];
    foreach ($st->fetchAll() as $r) $out[(int)$r['other_id']] = $r;
    return $out;
}

function match_report(string $type, int $id, bool $notify = true): array
{
    $res = ['candidates' => 0, 'matches' => 0, 'new' => 0, 'notified' => 0];
    $src = match_source_row($type, $id);
    if (!$src || !in_array($src['status'], ['open', 'matched'], true)) return $res;

    $other = $type === 'lost' ? 'found' : 'lost';
    $S     = match_prepare($src);
    $cands = match_candidates($type, $src);
    $res['candidates'] = count($cands);

    $qualified = [];
    $seen = [];
    foreach ($cands as $c) {
        $seen[(int)$c['id']] = true;
        $C = match_prepare($c);
        $r = $type === 'lost' ? match_score($S, $C) : match_score($C, $S);
        if ($r) $qualified[(int)$c['id']] = $r + ['row' => $c];
    }
    uasort($qualified, fn($a, $b) => $b['score'] <=> $a['score']);
    $qualified = array_slice($qualified, 0, MATCH_MAX_PER_REPORT, true);
    $res['matches'] = count($qualified);

    $pdo = db();
    $before = match_existing($type, $id);

    $up = $pdo->prepare("INSERT INTO report_matches (lost_report_id, found_report_id, similarity_score, score_detail, status)
                         VALUES (?,?,?,?, 'pending')
                         ON DUPLICATE KEY UPDATE
                           similarity_score = IF(status = 'pending', VALUES(similarity_score), similarity_score),
                           score_detail     = IF(status = 'pending', VALUES(score_detail), score_detail)");
    foreach ($qualified as $cid => $r) {
        [$lid, $fid] = $type === 'lost' ? [$id, $cid] : [$cid, $id];
        $up->execute([$lid, $fid, $r['score'], json_encode($r['detail'])]);
        if (!isset($before[$cid])) $res['new']++;
    }

    $stale = [];
    foreach ($before as $cid => $row) {
        if ($row['status'] === 'pending' && isset($seen[$cid]) && !isset($qualified[$cid])) $stale[] = (int)$row['id'];
    }
    if ($stale) {
        $in = implode(',', array_fill(0, count($stale), '?'));
        $pdo->prepare("DELETE FROM report_matches WHERE status = 'pending' AND id IN ($in)")->execute($stale);
    }

    if ($notify && $qualified) $res['notified'] = match_notify_new($type, $src, $qualified);
    return $res;
}

function match_notify_new(string $type, array $src, array $qualified): int
{
    $pdo   = db();
    $other = $type === 'lost' ? 'found' : 'lost';
    $after = match_existing($type, (int)$src['id']);
    $claim = $pdo->prepare('UPDATE report_matches SET notified_at = NOW() WHERE id = ? AND notified_at IS NULL');

    $claimed = [];
    foreach ($qualified as $cid => $r) {
        $m = $after[$cid] ?? null;
        if (!$m || $m['status'] !== 'pending' || $r['score'] < MATCH_NOTIFY_SCORE) continue;
        $claim->execute([(int)$m['id']]);
        if ($claim->rowCount() === 1) $claimed[(int)$m['id']] = ['score' => $r['score'], 'row' => $r['row']];
    }
    if (!$claimed) return 0;

    $sent = 0;
    $srcTitle = mb_substr((string)$src['title'], 0, 60);
    $otherLbl = $other === 'found' ? 'barang ditemukan' : 'laporan kehilangan';
    $myLbl    = $type === 'lost' ? 'kehilangan' : 'penemuan';

    if ($src['user_id'] !== null) {
        $n = count($claimed);
        $best = max(array_column($claimed, 'score'));
        $ids = array_keys($claimed);
        sort($ids);
        if ($n === 1) {
            $c = reset($claimed)['row'];
            $title = 'Ada barang yang mungkin cocok';
            $msg = 'Laporan ' . $myLbl . ' "' . $srcTitle . '" mungkin cocok dengan ' . $otherLbl . ' "' . mb_substr((string)$c['title'], 0, 60)
                 . '" (kemiripan ' . round($best) . '%). Ini hanya rekomendasi, mohon verifikasi.';
        } else {
            $title = "$n barang mungkin cocok";
            $msg = 'Ditemukan ' . $n . ' kemungkinan kecocokan untuk laporan ' . $myLbl . ' "' . $srcTitle . '" (skor tertinggi ' . round($best)
                 . '%). Ini hanya rekomendasi, mohon verifikasi.';
        }
        if (notify_user((int)$src['user_id'], 'match', $title, $msg, 'item.php?type=' . $type . '&id=' . (int)$src['id'], 'match:' . substr(sha1(implode(',', $ids)), 0, 24))) $sent++;
    }

    $byOwner = [];
    foreach ($claimed as $mid => $c) {
        $uid = $c['row']['user_id'];
        if ($uid !== null) $byOwner[(int)$uid][$mid] = $c;
    }
    foreach ($byOwner as $uid => $items) {
        $ids = array_keys($items);
        sort($ids);
        $best = max(array_column($items, 'score'));
        if (count($items) === 1) {
            $c = reset($items);
            $title = 'Laporan Anda mungkin cocok dengan laporan baru';
            $msg = 'Laporan ' . $myLbl . ' "' . $srcTitle . '" mungkin cocok dengan laporan Anda "' . mb_substr((string)$c['row']['title'], 0, 60)
                 . '" (kemiripan ' . round($best) . '%). Ini hanya rekomendasi, mohon verifikasi.';
            $link = 'item.php?type=' . $other . '&id=' . (int)$c['row']['id'];
        } else {
            $title = count($items) . ' laporan Anda mungkin cocok';
            $msg = count($items) . ' laporan Anda berpotensi cocok dengan laporan ' . $myLbl . ' "' . $srcTitle . '" (skor tertinggi ' . round($best) . '%).';
            $link = 'account/matches.php';
        }
        if (notify_user($uid, 'match', $title, $msg, $link, 'matchc:' . substr(sha1(implode(',', $ids)), 0, 24))) $sent++;
    }
    return $sent;
}

function match_run_all(int $limit = 1000, bool $notify = true): array
{
    $ids = db()->query("SELECT id FROM lost_reports WHERE status IN ('open','matched') ORDER BY id DESC LIMIT " . (int)$limit)->fetchAll(PDO::FETCH_COLUMN);
    $tot = ['reports' => 0, 'matches' => 0, 'new' => 0, 'notified' => 0];
    foreach ($ids as $id) {
        $r = match_report('lost', (int)$id, $notify);
        $tot['reports']++;
        $tot['matches']  += $r['matches'];
        $tot['new']      += $r['new'];
        $tot['notified'] += $r['notified'];
    }
    return $tot;
}

function match_hydrate(array $row): array
{
    $row['detail'] = json_decode((string)($row['score_detail'] ?? ''), true) ?: [];
    $row['has_wa'] = wa_normalize($row['reporter_contact'] ?? null) !== null;
    unset($row['reporter_contact'], $row['score_detail']);
    [$row['label'], $row['level']] = match_label((float)$row['similarity_score']);
    return $row;
}

function match_recommendations(string $type, int $id, int $limit = 10): array
{
    if (!valid_type($type)) return [];
    $mine = $type === 'lost' ? 'lost_report_id' : 'found_report_id';
    $oth  = $type === 'lost' ? 'found_report_id' : 'lost_report_id';
    $ot   = $type === 'lost' ? 'found' : 'lost';
    [$loc, $dt] = $ot === 'found' ? ['location_found', 'date_found'] : ['location_lost', 'date_lost'];
    $st = db()->prepare(
        "SELECT m.id AS match_id, m.similarity_score, m.score_detail, m.status AS match_status,
                '$ot' AS c_type, o.id AS c_id, o.user_id AS c_user_id, o.title AS c_title, o.image AS c_image, o.status AS c_status,
                o.$loc AS c_location, o.$dt AS c_date, o.reporter_contact, c.name AS c_category, c.icon AS c_icon
         FROM report_matches m
         JOIN " . match_table($ot) . " o ON o.id = m.$oth
         JOIN categories c ON c.id = o.category_id
         WHERE m.$mine = ? AND o.status <> 'closed'
           AND (m.status = 'confirmed' OR (m.status = 'pending' AND o.status IN ('open','matched')))
         ORDER BY m.similarity_score DESC LIMIT ?"
    );
    $st->bindValue(1, $id, PDO::PARAM_INT);
    $st->bindValue(2, $limit, PDO::PARAM_INT);
    $st->execute();
    return array_map('match_hydrate', $st->fetchAll());
}

function match_recommendations_for_user(int $userId, int $limit = 60): array
{
    $rows = [];
    foreach (['lost' => 'found', 'found' => 'lost'] as $mt => $ot) {
        $mine = $mt === 'lost' ? 'lost_report_id' : 'found_report_id';
        $oth  = $mt === 'lost' ? 'found_report_id' : 'lost_report_id';
        [$loc, $dt] = $ot === 'found' ? ['location_found', 'date_found'] : ['location_lost', 'date_lost'];
        $st = db()->prepare(
            "SELECT m.id AS match_id, m.similarity_score, m.score_detail, m.status AS match_status,
                    '$mt' AS my_type, r.id AS my_id, r.title AS my_title,
                    '$ot' AS c_type, o.id AS c_id, o.user_id AS c_user_id, o.title AS c_title, o.image AS c_image, o.status AS c_status,
                    o.$loc AS c_location, o.$dt AS c_date, o.reporter_contact, c.name AS c_category, c.icon AS c_icon
             FROM report_matches m
             JOIN " . match_table($mt) . " r ON r.id = m.$mine
             JOIN " . match_table($ot) . " o ON o.id = m.$oth
             JOIN categories c ON c.id = o.category_id
             WHERE r.user_id = ? AND r.status IN ('open','matched') AND o.status <> 'closed'
               AND (m.status = 'confirmed' OR (m.status = 'pending' AND o.status IN ('open','matched')))
             ORDER BY m.similarity_score DESC LIMIT ?"
        );
        $st->bindValue(1, $userId, PDO::PARAM_INT);
        $st->bindValue(2, $limit, PDO::PARAM_INT);
        $st->execute();
        foreach ($st->fetchAll() as $r) $rows[] = match_hydrate($r);
    }
    usort($rows, fn($a, $b) => $b['similarity_score'] <=> $a['similarity_score']);
    return array_slice($rows, 0, $limit);
}

function match_counts_for_user(int $userId): array
{
    $out = [];
    foreach (['lost', 'found'] as $t) {
        $mine = $t === 'lost' ? 'lost_report_id' : 'found_report_id';
        $oth  = $t === 'lost' ? 'found_report_id' : 'lost_report_id';
        $ot   = $t === 'lost' ? 'found' : 'lost';
        $st = db()->prepare(
            "SELECT r.id, COUNT(*) AS n FROM report_matches m
             JOIN " . match_table($t) . " r ON r.id = m.$mine
             JOIN " . match_table($ot) . " o ON o.id = m.$oth
             WHERE r.user_id = ? AND r.status IN ('open','matched') AND m.status = 'pending' AND o.status IN ('open','matched')
             GROUP BY r.id"
        );
        $st->execute([$userId]);
        foreach ($st->fetchAll() as $r) $out[$t . ':' . $r['id']] = (int)$r['n'];
    }
    return $out;
}

function match_pending_count_for_user(int $userId): int
{
    return array_sum(match_counts_for_user($userId));
}

function match_load(int $matchId): ?array
{
    $st = db()->prepare(
        "SELECT m.*, l.user_id AS lost_user, l.title AS lost_title, l.status AS lost_status,
                f.user_id AS found_user, f.title AS found_title, f.status AS found_status
         FROM report_matches m
         JOIN lost_reports l ON l.id = m.lost_report_id
         JOIN found_reports f ON f.id = m.found_report_id WHERE m.id = ?"
    );
    $st->execute([$matchId]);
    return $st->fetch() ?: null;
}

function match_reject(int $matchId): array
{
    $uid = current_user_id();
    $m = $uid ? match_load($matchId) : null;
    if (!$m) return ['ok' => false, 'message' => 'Rekomendasi tidak ditemukan.'];

    $isParty = ($m['lost_user'] !== null && (int)$m['lost_user'] === $uid) || ($m['found_user'] !== null && (int)$m['found_user'] === $uid);
    if (!$isParty && !is_admin()) return ['ok' => false, 'message' => 'Anda tidak berhak mengubah rekomendasi ini.'];
    if ($m['status'] === 'rejected') return ['ok' => true, 'message' => 'Rekomendasi sudah disembunyikan.'];
    if ($m['status'] === 'confirmed' && !is_admin()) return ['ok' => false, 'message' => 'Kecocokan yang sudah dikonfirmasi hanya dapat dibatalkan admin.'];

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE report_matches SET status = 'rejected' WHERE id = ?")->execute([$matchId]);
        if ($m['status'] === 'confirmed') {
            foreach (['lost' => (int)$m['lost_report_id'], 'found' => (int)$m['found_report_id']] as $t => $rid) {
                $col = $t === 'lost' ? 'lost_report_id' : 'found_report_id';
                $st = $pdo->prepare("SELECT COUNT(*) FROM report_matches WHERE $col = ? AND status = 'confirmed'");
                $st->execute([$rid]);
                if ((int)$st->fetchColumn() === 0) {
                    $pdo->prepare('UPDATE ' . match_table($t) . " SET status = 'open' WHERE id = ? AND status = 'matched'")->execute([$rid]);
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('match_reject: ' . $e->getMessage());
        return ['ok' => false, 'message' => 'Terjadi kesalahan pada server.'];
    }
    log_activity($uid, 'match_reject', 'Rekomendasi #' . $matchId . ' ditandai bukan kecocokan');
    if (is_admin() && !$isParty) admin_log($pdo, 'match_reject', 'report_matches', $matchId, 'Admin menolak/membatalkan rekomendasi');
    return ['ok' => true, 'message' => 'Rekomendasi disembunyikan. Terima kasih atas masukannya.'];
}

function match_confirm(int $matchId): array
{
    if (!is_admin()) return ['ok' => false, 'message' => 'Hanya admin yang dapat mengonfirmasi kecocokan.'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare(
            "SELECT m.*, l.user_id AS lost_user, l.title AS lost_title, l.status AS lost_status,
                    f.user_id AS found_user, f.title AS found_title, f.status AS found_status
             FROM report_matches m JOIN lost_reports l ON l.id = m.lost_report_id JOIN found_reports f ON f.id = m.found_report_id
             WHERE m.id = ? FOR UPDATE"
        );
        $st->execute([$matchId]);
        $m = $st->fetch();
        if (!$m) { $pdo->rollBack(); return ['ok' => false, 'message' => 'Rekomendasi tidak ditemukan.']; }
        if ($m['status'] === 'confirmed') { $pdo->rollBack(); return ['ok' => true, 'message' => 'Kecocokan sudah dikonfirmasi.']; }
        if ($m['status'] !== 'pending') { $pdo->rollBack(); return ['ok' => false, 'message' => 'Rekomendasi ini sudah ditolak.']; }
        if (!in_array($m['lost_status'], ['open', 'matched'], true) || !in_array($m['found_status'], ['open', 'matched'], true)) {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Salah satu laporan sudah COMPLETED atau CLOSED.'];
        }
        $pdo->prepare("UPDATE report_matches SET status = 'confirmed', confirmed_by = ?, confirmed_at = NOW() WHERE id = ?")
            ->execute([current_user_id(), $matchId]);
        $pdo->prepare("UPDATE lost_reports  SET status = 'matched' WHERE id = ? AND status = 'open'")->execute([$m['lost_report_id']]);
        $pdo->prepare("UPDATE found_reports SET status = 'matched' WHERE id = ? AND status = 'open'")->execute([$m['found_report_id']]);
        admin_log($pdo, 'match_confirm', 'report_matches', $matchId, 'Konfirmasi: "' . mb_substr($m['lost_title'], 0, 40) . '" <-> "' . mb_substr($m['found_title'], 0, 40) . '"');
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('match_confirm: ' . $e->getMessage());
        return ['ok' => false, 'message' => 'Terjadi kesalahan pada server.'];
    }
    $tail = ' Ini belum memastikan kepemilikan: pemilik tetap perlu memverifikasi saat serah terima.';
    if ($m['lost_user'] !== null) {
        notify_user((int)$m['lost_user'], 'match', 'Kecocokan ditandai MATCHED oleh admin',
            'Laporan Anda "' . mb_substr($m['lost_title'], 0, 60) . '" ditandai cocok dengan temuan "' . mb_substr($m['found_title'], 0, 60) . '".' . $tail,
            'item.php?type=lost&id=' . (int)$m['lost_report_id'], 'confirm:' . $matchId . ':' . $m['lost_user']);
    }
    if ($m['found_user'] !== null) {
        notify_user((int)$m['found_user'], 'match', 'Kecocokan ditandai MATCHED oleh admin',
            'Laporan temuan Anda "' . mb_substr($m['found_title'], 0, 60) . '" ditandai cocok dengan laporan kehilangan "' . mb_substr($m['lost_title'], 0, 60) . '".' . $tail,
            'item.php?type=found&id=' . (int)$m['found_report_id'], 'confirm:' . $matchId . ':' . $m['found_user']);
    }
    return ['ok' => true, 'message' => 'Kecocokan dikonfirmasi. Kedua laporan kini berstatus MATCHED.'];
}

function report_event_created(string $type, int $id, ?int $ownerId, string $title, string $ownerName): void
{
    $lbl  = $type === 'lost' ? 'barang hilang' : 'barang ditemukan';
    $link = "item.php?type=$type&id=$id";
    if ($ownerId) {
        notify_user($ownerId, 'report', 'Laporan Anda berhasil dibuat',
            'Laporan ' . $lbl . ' "' . mb_substr($title, 0, 60) . '" kini tampil di daftar. Kami akan memberi tahu bila ada barang yang mungkin cocok.',
            $link, "created:$type:$id");
    }
    notify_admins('report', 'Laporan baru: ' . mb_substr($title, 0, 60),
        'Laporan ' . $lbl . ' baru dari ' . mb_substr($ownerName, 0, 60) . '.', $link, "newreport:$type:$id", $ownerId);
    match_report($type, $id, true);
}

function report_event_updated(string $type, int $id): void
{
    match_report($type, $id, true);
}

function report_event_status(string $type, int $id, array $meta, string $newStatus, bool $byAdminNotOwner): void
{
    [$label] = status_info($type, $newStatus);
    $link  = "item.php?type=$type&id=$id";
    $title = mb_substr((string)$meta['title'], 0, 60);
    $actor = current_user_id();
    $hour  = date('YmdH');

    if ($byAdminNotOwner && $meta['user_id']) {
        notify_user((int)$meta['user_id'], 'status', 'Status laporan Anda berubah',
            'Laporan "' . $title . "\" kini berstatus $label.", $link, "st:$type:$id:$newStatus:$hour");
    }

    $col = $type === 'lost' ? 'lost_report_id' : 'found_report_id';
    $oth = $type === 'lost' ? 'found_report_id' : 'lost_report_id';
    $ot  = $type === 'lost' ? 'found' : 'lost';
    $st = db()->prepare("SELECT o.id, o.user_id, o.title FROM report_matches m JOIN " . match_table($ot) . " o ON o.id = m.$oth
                         WHERE m.$col = ? AND m.status IN ('pending','confirmed') AND o.user_id IS NOT NULL");
    $st->execute([$id]);
    $done = [];
    foreach ($st->fetchAll() as $o) {
        $uid = (int)$o['user_id'];
        if ($uid === $actor || $uid === (int)($meta['user_id'] ?? 0) || isset($done[$uid])) continue;
        $done[$uid] = true;
        notify_user($uid, 'status', 'Status laporan terkait berubah',
            'Laporan ' . ($type === 'lost' ? 'kehilangan' : 'penemuan') . ' "' . $title . '" yang mungkin cocok dengan laporan Anda "'
            . mb_substr((string)$o['title'], 0, 50) . "\" kini berstatus $label.",
            "item.php?type=$ot&id=" . (int)$o['id'], "stp:$type:$id:$newStatus:$uid:$hour");
    }
    if ($newStatus === 'open') match_report($type, $id, true);
}

function admin_match_where(array $f): array
{
    $sql = ' WHERE 1=1';
    $p = [];
    if (in_array($f['status'] ?? '', ['pending', 'confirmed', 'rejected'], true)) { $sql .= ' AND m.status = ?'; $p[] = $f['status']; }
    if (isset($f['min']) && (int)$f['min'] > 0) { $sql .= ' AND m.similarity_score >= ?'; $p[] = (int)$f['min']; }
    return [$sql, $p];
}

function admin_count_matches(array $f): int
{
    [$w, $p] = admin_match_where($f);
    $st = db()->prepare('SELECT COUNT(*) FROM report_matches m' . $w);
    $st->execute($p);
    return (int)$st->fetchColumn();
}

function admin_list_matches(array $f, int $limit, int $offset): array
{
    [$w, $p] = admin_match_where($f);
    $st = db()->prepare(
        "SELECT m.id, m.similarity_score, m.score_detail, m.status, m.notified_at, m.created_at,
                l.id AS lost_id, l.title AS lost_title, l.status AS lost_status, COALESCE(lu.name, l.reporter_name) AS lost_owner,
                f.id AS found_id, f.title AS found_title, f.status AS found_status, COALESCE(fu.name, f.reporter_name) AS found_owner
         FROM report_matches m
         JOIN lost_reports l ON l.id = m.lost_report_id  LEFT JOIN users lu ON lu.id = l.user_id
         JOIN found_reports f ON f.id = m.found_report_id LEFT JOIN users fu ON fu.id = f.user_id"
        . $w . ' ORDER BY m.similarity_score DESC, m.id DESC LIMIT ? OFFSET ?'
    );
    foreach ($p as $i => $v) $st->bindValue($i + 1, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    $st->bindValue(count($p) + 1, $limit, PDO::PARAM_INT);
    $st->bindValue(count($p) + 2, $offset, PDO::PARAM_INT);
    $st->execute();
    return array_map(function ($r) {
        $r['detail'] = json_decode((string)($r['score_detail'] ?? ''), true) ?: [];
        [$r['label'], $r['level']] = match_label((float)$r['similarity_score']);
        return $r;
    }, $st->fetchAll());
}

function admin_match_stats(): array
{
    $out = ['pending' => 0, 'confirmed' => 0, 'rejected' => 0];
    foreach (db()->query('SELECT status, COUNT(*) AS n FROM report_matches GROUP BY status')->fetchAll() as $r) $out[$r['status']] = (int)$r['n'];
    return $out;
}
