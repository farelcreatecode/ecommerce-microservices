<?php
/**
 * Definisi Routing untuk Service Pembayaran (5 REST API Endpoint).
 */

require_once __DIR__ . '/controllers/PembayaranController.php';
require_once __DIR__ . '/helpers/Response.php';

function dispatchPembayaranRoute(string $method, string $path, Observability $obs): void
{
    if ($method === 'GET' && $path === '/metrics') {
        header('Content-Type: text/plain; version=0.0.4; charset=utf-8');
        echo $obs->renderPrometheusMetrics();
        return;
    }

    if ($method === 'GET' && $path === '/health') {
        Response::success(200, 'Service Pembayaran sehat.', ['status' => 'UP', 'service' => 'service-pembayaran']);
        return;
    }

    $controller = new PembayaranController($obs);

    // 1. GET /pembayaran
    if ($method === 'GET' && $path === '/pembayaran') {
        $controller->index();
        return;
    }

    // 2. POST /pembayaran
    if ($method === 'POST' && $path === '/pembayaran') {
        $controller->store();
        return;
    }

    // 4. PUT /pembayaran/{id}/status
    if ($method === 'PUT' && preg_match('#^/pembayaran/([0-9]+)/status$#', $path, $matches)) {
        $controller->updateStatus((int)$matches[1]);
        return;
    }

    // 3 & 5. GET/DELETE /pembayaran/{id}
    if (preg_match('#^/pembayaran/([0-9]+)$#', $path, $matches)) {
        $id = (int)$matches[1];

        if ($method === 'GET') {
            $controller->show($id);
            return;
        }
        if ($method === 'DELETE') {
            $controller->destroy($id);
            return;
        }
    }

    Response::error(404, "Endpoint {$method} {$path} tidak ditemukan di Service Pembayaran.");
}
