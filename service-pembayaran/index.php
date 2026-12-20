<?php
/**
 * Entry Point Service Pembayaran
 * Dijalankan pada http://localhost:8003
 * Perintah: php -S localhost:8003 index.php
 */

require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/helpers/Observability.php';
require_once __DIR__ . '/helpers/Response.php';
require_once __DIR__ . '/routes.php';

$obs = new Observability('service-pembayaran');
Response::setObservability($obs);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($path, '/') ?: '/';

if ($method === 'OPTIONS') {
    Response::success(200, 'OK');
    exit;
}

try {
    dispatchPembayaranRoute($method, $path, $obs);
} catch (PDOException $e) {
    Response::error(500, 'Kesalahan database pada Service Pembayaran.', $e->getMessage());
} catch (Throwable $e) {
    Response::error(500, 'Kesalahan internal pada Service Pembayaran.', $e->getMessage());
}
