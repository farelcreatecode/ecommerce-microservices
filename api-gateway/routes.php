<?php
/**
 * Definisi Routing API Gateway (http://localhost:8000).
 * Seluruh request REST API diarahkan ke microservice yang sesuai.
 */

require_once __DIR__ . '/helpers/GatewayProxy.php';
require_once __DIR__ . '/helpers/JwtHelper.php';

function dispatchGatewayRoute(string $method, string $path, array $config, Observability $obs): void
{
    $rootDir = dirname(__DIR__);

    // 1. Halaman Dashboard Bootstrap 5
    if ($method === 'GET' && ($path === '/' || $path === '/dashboard')) {
        $dashboardFile = $rootDir . '/dashboard/index.html';
        if (file_exists($dashboardFile)) {
            header('Content-Type: text/html; charset=utf-8');
            readfile($dashboardFile);
            return;
        }
    }

    if ($method === 'GET' && $path === '/dashboard/app.js') {
        $jsFile = $rootDir . '/dashboard/app.js';
        if (file_exists($jsFile)) {
            header('Content-Type: application/javascript; charset=utf-8');
            readfile($jsFile);
            return;
        }
    }

    // 2. Dokumentasi Swagger UI & OpenAPI 3.0 YAML
    if ($method === 'GET' && $path === '/docs') {
        $swaggerFile = $rootDir . '/documentation/index.html';
        if (file_exists($swaggerFile)) {
            header('Content-Type: text/html; charset=utf-8');
            readfile($swaggerFile);
            return;
        }
    }

    if ($method === 'GET' && $path === '/documentation/openapi.yaml') {
        $yamlFile = $rootDir . '/documentation/openapi.yaml';
        if (file_exists($yamlFile)) {
            GatewayProxy::sendCorsHeaders();
            header('Content-Type: application/yaml; charset=utf-8');
            readfile($yamlFile);
            return;
        }
    }

    if ($method === 'GET' && $path === '/laporan') {
        $reportFile = $rootDir . '/documentation/laporan-proyek.html';
        if (file_exists($reportFile)) {
            header('Content-Type: text/html; charset=utf-8');
            readfile($reportFile);
            return;
        }
    }

    // 3. Endpoint Observability Prometheus & Tracing
    if ($method === 'GET' && $path === '/metrics') {
        header('Content-Type: text/plain; version=0.0.4; charset=utf-8');
        echo $obs->renderPrometheusMetrics();
        return;
    }

    if ($method === 'GET' && $path === '/metrics/summary') {
        GatewayProxy::sendJson(200, [
            'success' => true,
            'status_code' => 200,
            'message' => 'Ringkasan metrik seluruh service.',
            'data' => $obs->getAllMetricsSummary(),
        ], $obs);
        return;
    }

    if ($method === 'GET' && $path === '/traces') {
        $limit = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 20;
        GatewayProxy::sendJson(200, [
            'success' => true,
            'status_code' => 200,
            'message' => 'Daftar distributed trace terbaru.',
            'data' => $obs->getRecentTraces($limit),
        ], $obs);
        return;
    }

    // 4. Health Check Agregat seluruh microservice (untuk dashboard)
    if ($method === 'GET' && $path === '/health') {
        $statuses = [
            'api-gateway' => ['status' => 'UP', 'url' => envValue('GATEWAY_URL', 'http://localhost:8000')],
        ];
        foreach ($config['services'] as $svc) {
            $ch = curl_init($svc['url'] . '/health');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 2,
                CURLOPT_CONNECTTIMEOUT => 2,
            ]);
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $statuses[$svc['name']] = [
                'status' => ($res !== false && $code === 200) ? 'UP' : 'DOWN',
                'url' => $svc['url'],
                'http_code' => $code,
            ];
        }

        GatewayProxy::sendJson(200, [
            'success' => true,
            'status_code' => 200,
            'message' => 'Status kesehatan seluruh service.',
            'data' => $statuses,
        ], $obs);
        return;
    }

    // 5. Helper Pembuat JWT Token untuk Pengujian & Dashboard
    if ($path === '/auth/token' && in_array($method, ['GET', 'POST'], true)) {
        $secret = envValue('JWT_SECRET', '');
        if ($secret === '') {
            GatewayProxy::sendJson(500, [
                'success' => false,
                'status_code' => 500,
                'message' => 'JWT_SECRET belum dikonfigurasi pada .env.',
            ], $obs);
            return;
        }

        $body = json_decode((string)file_get_contents('php://input'), true) ?: [];
        $isExpired = isset($_GET['expired']) && $_GET['expired'] === '1'
            || !empty($body['expired']);
        $sub = $body['sub'] ?? ($_GET['sub'] ?? 'mahasiswa-ecommerce');
        $ttl = $isExpired ? -3600 : (int)envValue('JWT_EXPIRES_IN', '3600');

        $token = JwtHelper::encode(['sub' => (string)$sub, 'role' => 'student'], $secret, $ttl);

        GatewayProxy::sendJson(200, [
            'success' => true,
            'status_code' => 200,
            'message' => $isExpired ? 'Token JWT kedaluwarsa berhasil dibuat untuk pengujian.' : 'Token JWT valid berhasil dibuat.',
            'data' => [
                'token_type' => 'Bearer',
                'algorithm' => 'HS256',
                'expired' => $isExpired,
                'expires_in' => $ttl,
                'access_token' => $token,
            ],
        ], $obs);
        return;
    }

    // 6. Routing ke 3 Microservice berdasarkan prefix path
    foreach ($config['services'] as $svc) {
        $prefix = $svc['prefix'];
        if ($path === $prefix || strpos($path, $prefix . '/') === 0) {
            GatewayProxy::forward($svc['url'], $svc['name'], $obs, $config['timeout']);
            return;
        }
    }

    // Route tidak dikenali
    GatewayProxy::sendJson(404, [
        'success' => false,
        'status_code' => 404,
        'message' => "Route {$method} {$path} tidak ditemukan pada API Gateway.",
        'errors' => null,
        'meta' => [
            'service' => 'api-gateway',
            'request_id' => $obs->getRequestId(),
            'trace_id' => $obs->getTraceId(),
        ],
    ], $obs);
}
