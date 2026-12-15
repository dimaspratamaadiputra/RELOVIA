<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Hanya bisa dijalankan dari CLI.'); }

require_once __DIR__ . '/../config/database.php';

[, $name, $email, $password] = array_pad($argv, 4, null);
if (!$name || !$email || !$password) {
    exit("Pemakaian: php create_admin.php \"Nama\" email password\n");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) exit("Format email tidak valid.\n");
if (strlen($password) < 8) exit("Password minimal 8 karakter.\n");

try {
    $st = db()->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'admin')");
    $st->execute([$name, strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
    echo "Admin '$email' berhasil dibuat.\n";
} catch (PDOException $e) {
    echo $e->getCode() === '23000'
        ? "Email sudah terdaftar.\n"
        : "Gagal: " . $e->getMessage() . "\n";
}
