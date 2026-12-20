<?php
/**
 * Entry Point API Gateway
 * Satu-satunya pintu masuk client ke sistem Microservices E-Commerce.
 * Dijalankan pada http://localhost:8000
 * Perintah: php -S localhost:8000 index.php
 */

require_once __DIR__ . '/config/env.php';
$servicesConfig = require __DIR__ . '/config/services.php';
require_once __DIR__ . '/helpers/Observability.php';
require_once __DIR__ . '/helpers/GatewayProxy.php';
require_once __DIR__ . '/routes.php';

$obs = new Observability('api-gateway');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($path, '/') ?: '/';

// Tangani preflight CORS secara langsung di gateway
if ($method === 'OPTIONS') {
    GatewayProxy::sendCorsHeaders();
    http_response_code(200);
    exit;
}

try {
    dispatchGatewayRoute($method, $path, $servicesConfig, $obs);
} catch (Throwable $e) {
    GatewayProxy::sendJson(500, [
        'success' => false,
        'status_code' => 500,
        'message' => 'Kesalahan internal pada API Gateway.',
        'errors' => $e->getMessage(),
        'meta' => [
            'service' => 'api-gateway',
            'request_id' => $obs->getRequestId(),
            'trace_id' => $obs->getTraceId(),
        ],
    ], $obs);
}
