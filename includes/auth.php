<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

const AUTH_DUMMY_HASH = '$2y$10$rwxqzK4pkAADs3d9ON5aaOPRJ7SsF1k7AYudWA8AO1TVZtskU4vfm';

function activity_meta(string $action): array
{
    return match ($action) {
        'register'        => ['Akun dibuat',           'bi-person-plus',        'blue'],
        'login'           => ['Masuk',                 'bi-box-arrow-in-right', 'green'],
        'login_failed'    => ['Percobaan masuk gagal', 'bi-shield-exclamation', 'red'],
        'logout'          => ['Keluar',                'bi-box-arrow-right',    'gray'],
        'profile_update'  => ['Profil diperbarui',     'bi-pencil-square',      'blue'],
        'avatar_update'   => ['Foto profil diganti',   'bi-image',              'cyan'],
        'avatar_remove'   => ['Foto profil dihapus',   'bi-image-alt',          'gray'],
        'password_change' => ['Password diubah',       'bi-key',                'amber'],
        'report_create'   => ['Laporan dibuat',        'bi-file-earmark-plus',  'blue'],
        'report_update'   => ['Laporan diperbarui',    'bi-pencil-square',      'blue'],
        'report_status'   => ['Status laporan diubah', 'bi-arrow-repeat',       'cyan'],
        'report_delete'   => ['Laporan dihapus',       'bi-trash',              'red'],
        'contact_reporter'=> ['Membuka kontak pelapor','bi-whatsapp',           'green'],
        'match_reject'    => ['Rekomendasi disembunyikan','bi-eye-slash',       'gray'],
        default           => [ucfirst(str_replace('_', ' ', $action)), 'bi-activity', 'gray'],
    };
}

function log_activity(int $userId, string $action, ?string $description = null): void
{
    try {
        $pdo = db();
        $pdo->prepare('INSERT INTO user_activities (user_id, action, description, ip_address, user_agent) VALUES (?,?,?,?,?)')
            ->execute([$userId, $action, $description !== null ? mb_substr($description, 0, 255) : null,
                       client_ip(), substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
        if (random_int(1, 100) === 1) {
            $pdo->exec('DELETE FROM user_activities WHERE created_at < (NOW() - INTERVAL 180 DAY)');
        }
    } catch (Throwable $e) {
        error_log('log_activity: ' . $e->getMessage());
    }
}

function get_activities(int $userId, int $limit, int $offset): array
{
    $st = db()->prepare('SELECT action, description, ip_address, user_agent, created_at
                         FROM user_activities WHERE user_id = ? ORDER BY id DESC LIMIT ? OFFSET ?');
    $st->bindValue(1, $userId, PDO::PARAM_INT);
    $st->bindValue(2, $limit, PDO::PARAM_INT);
    $st->bindValue(3, $offset, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function count_activities(int $userId): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM user_activities WHERE user_id = ?');
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}

function normalize_spaces(string $s): string
{
    return trim((string)preg_replace('/\s+/u', ' ', $s));
}

function validate_password_rules(string $pw): ?string
{
    if (strlen($pw) < PASSWORD_MIN_LEN)  return 'Password minimal ' . PASSWORD_MIN_LEN . ' karakter.';
    if (strlen($pw) > 72)                return 'Password maksimal 72 karakter.';
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Password harus mengandung huruf dan angka.';
    }
    return null;
}

function validate_profile_fields(array $in): array
{
    $errors = [];
    $data = [
        'name'      => normalize_spaces((string)($in['name'] ?? '')),
        'phone'     => normalize_spaces((string)($in['phone'] ?? '')),
        'campus_id' => strtoupper(trim((string)($in['campus_id'] ?? ''))),
    ];

    $len = mb_strlen($data['name']);
    if ($len < 3 || $len > 100) {
        $errors['name'] = 'Nama harus 3-100 karakter.';
    } elseif (!preg_match("/^[\p{L}\p{M}\s.'\-]+$/u", $data['name'])) {
        $errors['name'] = 'Nama hanya boleh berisi huruf, spasi, titik, apostrof, dan tanda hubung.';
    }
    if ($data['phone'] !== '' && !preg_match('/^\+?[0-9][0-9\s\-]{7,18}$/', $data['phone'])) {
        $errors['phone'] = 'Nomor telepon tidak valid (8-20 digit, boleh diawali +).';
    }
    if ($data['campus_id'] !== '' && !preg_match('/^[A-Z0-9.\-]{4,30}$/', $data['campus_id'])) {
        $errors['campus_id'] = 'NIM/NIP hanya boleh huruf, angka, titik, dan tanda hubung (4-30 karakter).';
    }
    return [$data, $errors];
}

function validate_registration(array $in): array
{
    [$data, $errors] = validate_profile_fields($in);
    $data['email'] = strtolower(trim((string)($in['email'] ?? '')));
    $password = (string)($in['password'] ?? '');
    $confirm  = (string)($in['password_confirm'] ?? '');

    if ($data['email'] === '' || strlen($data['email']) > 150 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Alamat email tidak valid.';
    }
    if ($err = validate_password_rules($password)) {
        $errors['password'] = $err;
    } elseif (!hash_equals($password, $confirm)) {
        $errors['password_confirm'] = 'Konfirmasi password tidak sama.';
    }
    if (empty($in['agree'])) {
        $errors['agree'] = 'Anda harus menyetujui ketentuan penggunaan.';
    }
    return [$data, $errors];
}

function register_ip_blocked(): bool
{
    $st = db()->prepare("SELECT COUNT(*) FROM user_activities
                         WHERE action = 'register' AND ip_address = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
    $st->execute([client_ip()]);
    return (int)$st->fetchColumn() >= REGISTER_MAX_PER_IP_HOUR;
}

function register_user(array $data, string $password): array
{
    $pdo = db();
    $st = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
    $st->execute([$data['email']]);
    if ($st->fetchColumn()) {
        return ['ok' => false, 'errors' => ['email' => 'Email ini sudah terdaftar. Silakan masuk.']];
    }
    try {
        $pdo->prepare("INSERT INTO users (name, email, password_hash, role, phone, campus_id) VALUES (?,?,?, 'viewer', ?, ?)")
            ->execute([
                $data['name'], $data['email'], password_hash($password, PASSWORD_DEFAULT),
                $data['phone'] !== '' ? $data['phone'] : null,
                $data['campus_id'] !== '' ? $data['campus_id'] : null,
            ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'errors' => ['email' => 'Email ini sudah terdaftar. Silakan masuk.']];
        }
        throw $e;
    }
    $id = (int)$pdo->lastInsertId();
    log_activity($id, 'register', 'Akun dibuat');
    return ['ok' => true, 'id' => $id];
}

function attempt_login(string $email, string $password): array
{
    $email = strtolower(trim($email));
    if ($email === '' || $password === '' || strlen($password) > 1000 || strlen($email) > 150) {
        return ['ok' => false, 'error' => 'Email dan password wajib diisi.'];
    }
    if (login_is_locked($email)) {
        $mins = (int)ceil(LOGIN_LOCK_SECONDS / 60);
        return ['ok' => false, 'error' => "Terlalu banyak percobaan gagal. Coba lagi sekitar $mins menit lagi."];
    }

    $st = db()->prepare('SELECT id, password_hash, is_active FROM users WHERE email = ? LIMIT 1');
    $st->execute([$email]);
    $user = $st->fetch();

    $valid = password_verify($password, $user['password_hash'] ?? AUTH_DUMMY_HASH) && $user;
    if (!$valid) {
        login_register_failure($email);
        if ($user) log_activity((int)$user['id'], 'login_failed', 'Password salah');
        return ['ok' => false, 'error' => 'Email atau password salah.'];
    }
    if ((int)$user['is_active'] !== 1) {
        return ['ok' => false, 'error' => 'Akun Anda dinonaktifkan. Hubungi admin kampus.'];
    }

    $id = (int)$user['id'];
    login_reset_attempts($email);
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
    log_activity($id, 'login', 'Berhasil masuk');
    return ['ok' => true, 'user_id' => $id];
}

function update_profile(int $id, array $data): void
{
    db()->prepare('UPDATE users SET name = ?, phone = ?, campus_id = ? WHERE id = ?')
        ->execute([
            $data['name'],
            $data['phone'] !== '' ? $data['phone'] : null,
            $data['campus_id'] !== '' ? $data['campus_id'] : null,
            $id,
        ]);
    log_activity($id, 'profile_update', 'Data profil diperbarui');
}

function save_avatar_upload(array $file): array
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Unggahan foto gagal. Coba lagi.'];
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $info = isset(UPLOAD_ALLOWED_MIME[$mime]) ? @getimagesize($file['tmp_name']) : false;
    if ($info === false) {
        return ['ok' => false, 'error' => 'Format foto harus JPG, PNG, atau WEBP.'];
    }
    [$w, $h] = $info;
    if ($w < 64 || $h < 64) {
        return ['ok' => false, 'error' => 'Resolusi foto minimal 64x64 piksel.'];
    }
    if ($w * $h > 25_000_000) {
        return ['ok' => false, 'error' => 'Resolusi foto terlalu besar.'];
    }

    if (!function_exists('imagecreatefromstring')) {
        return save_image_upload($file, 'avatars');
    }

    $src = @imagecreatefromstring((string)file_get_contents($file['tmp_name']));
    if ($src === false) {
        return ['ok' => false, 'error' => 'Gambar rusak atau tidak dapat dibaca.'];
    }
    $side = min($w, $h);
    $dst  = imagecreatetruecolor(AVATAR_SIZE, AVATAR_SIZE);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), AVATAR_SIZE, AVATAR_SIZE, $side, $side);

    $name = bin2hex(random_bytes(16)) . '.jpg';
    $ok = imagejpeg($dst, UPLOAD_PATH . '/avatars/' . $name, 85);
    imagedestroy($src);
    imagedestroy($dst);
    return $ok ? ['ok' => true, 'filename' => $name] : ['ok' => false, 'error' => 'Gagal menyimpan foto.'];
}

function delete_avatar_file(?string $name): void
{
    if ($name && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
        $path = UPLOAD_PATH . '/avatars/' . $name;
        if (is_file($path)) @unlink($path);
    }
}

function set_avatar(int $userId, ?string $newFile): void
{
    $pdo = db();
    $st = $pdo->prepare('SELECT avatar FROM users WHERE id = ?');
    $st->execute([$userId]);
    $old = $st->fetchColumn() ?: null;
    $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?')->execute([$newFile, $userId]);
    delete_avatar_file($old ?: null);
    log_activity($userId, $newFile ? 'avatar_update' : 'avatar_remove', $newFile ? 'Foto profil diganti' : 'Foto profil dihapus');
}

function change_password(int $userId, string $current, string $new, string $confirm): array
{
    $errors = [];
    $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute([$userId]);
    $hash = (string)$st->fetchColumn();

    if ($current === '' || !password_verify($current, $hash)) {
        $errors['current'] = 'Password saat ini salah.';
    }
    if ($err = validate_password_rules($new)) {
        $errors['new'] = $err;
    } elseif ($current !== '' && hash_equals($current, $new)) {
        $errors['new'] = 'Password baru harus berbeda dari password saat ini.';
    } elseif (!hash_equals($new, $confirm)) {
        $errors['confirm'] = 'Konfirmasi password tidak sama.';
    }
    if ($errors) return $errors;

    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
    log_activity($userId, 'password_change', 'Password diubah');
    return [];
}

function get_user_reports(int $userId, int $limit = 100): array
{
    $st = db()->prepare(
        "(SELECT 'lost' AS type, r.id, r.title, r.status, r.image, r.tracking_code, r.date_lost AS event_date, r.created_at,
                 c.name AS category_name, c.icon AS category_icon
          FROM lost_reports r JOIN categories c ON c.id = r.category_id WHERE r.user_id = ?)
         UNION ALL
         (SELECT 'found' AS type, r.id, r.title, r.status, r.image, r.tracking_code, r.date_found AS event_date, r.created_at,
                 c.name AS category_name, c.icon AS category_icon
          FROM found_reports r JOIN categories c ON c.id = r.category_id WHERE r.user_id = ?)
         ORDER BY created_at DESC LIMIT ?"
    );
    $st->bindValue(1, $userId, PDO::PARAM_INT);
    $st->bindValue(2, $userId, PDO::PARAM_INT);
    $st->bindValue(3, $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function get_user_counts(int $userId): array
{
    $st = db()->prepare(
        "SELECT
           (SELECT COUNT(*) FROM lost_reports  WHERE user_id = :a) AS lost,
           (SELECT COUNT(*) FROM found_reports WHERE user_id = :b) AS found,
           (SELECT COUNT(*) FROM lost_reports  WHERE user_id = :c AND status = 'reunited')
         + (SELECT COUNT(*) FROM found_reports WHERE user_id = :d AND status = 'reunited') AS reunited"
    );
    $st->execute([':a' => $userId, ':b' => $userId, ':c' => $userId, ':d' => $userId]);
    return array_map('intval', $st->fetch());
}
