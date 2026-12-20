<?php
/**
 * Script CLI untuk membuat token JWT HS256 (valid atau kedaluwarsa) untuk pengujian.
 *
 * Penggunaan:
 *   php scripts/generate-jwt.php                -> Token valid 1 jam
 *   php scripts/generate-jwt.php --expired      -> Token sudah kedaluwarsa (untuk uji skenario 7)
 *   php scripts/generate-jwt.php --sub=budi     -> Token dengan custom subject
 */

require_once dirname(__DIR__) . '/service-pesanan/config/env.php';
require_once dirname(__DIR__) . '/service-pesanan/helpers/JwtHelper.php';

$secret = envValue('JWT_SECRET', '');
if ($secret === '') {
    fwrite(STDERR, "Error: JWT_SECRET tidak ditemukan di file .env\n");
    exit(1);
}

$expired = in_array('--expired', $argv, true);
$sub = 'mahasiswa-ecommerce';
foreach ($argv as $arg) {
    if (strpos($arg, '--sub=') === 0) {
        $sub = substr($arg, 6);
    }
}

$ttl = $expired ? -3600 : (int)envValue('JWT_EXPIRES_IN', '3600');
$token = JwtHelper::encode([
    'sub' => $sub,
    'role' => 'student',
], $secret, $ttl);

echo ($expired ? "=== EXPIRED JWT TOKEN ===" : "=== VALID JWT TOKEN ===") . PHP_EOL;
echo $token . PHP_EOL;
