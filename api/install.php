<?php
// Jalankan dari terminal Laragon setelah database.sql diimpor.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/config.php';
header('Content-Type: text/plain; charset=utf-8');
try {
    $pdo = db();
    $sql = file_get_contents(__DIR__ . '/../database.sql');
    $sql = preg_replace('/^CREATE DATABASE.*;\s*|^USE tumbuloka;\s*/mi', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', (string)$sql))) as $statement) $pdo->exec($statement);
    $add = $pdo->prepare('INSERT IGNORE INTO users(name,email,password_hash,role) VALUES(?,?,?,?)');
    $add->execute(['Pemilik Tanaman','user@tumbuloka.com',password_hash('user123',PASSWORD_DEFAULT),'pengguna']);
    $add->execute(['Administrator','admin@tumbuloka.com',password_hash('admin123',PASSWORD_DEFAULT),'admin']);
    echo "Database siap. Akun pengguna: user@tumbuloka.com / user123\nAkun admin: admin@tumbuloka.com / admin123\nHapus api/install.php setelah instalasi.";
} catch (Throwable $e) {
    http_response_code(500);
    error_log((string)$e);
    echo "Instalasi gagal. Pastikan MySQL Laragon aktif, database tumbuloka tersedia, dan konfigurasi api/config.php benar.";
}
