<?php
/**
 * Definisi Routing untuk Service Pesanan (5 REST API Endpoint).
 */

require_once __DIR__ . '/controllers/PesananController.php';
require_once __DIR__ . '/helpers/Response.php';

function dispatchPesananRoute(string $method, string $path, Observability $obs): void
{
    if ($method === 'GET' && $path === '/metrics') {
        header('Content-Type: text/plain; version=0.0.4; charset=utf-8');
        echo $obs->renderPrometheusMetrics();
        return;
    }

    if ($method === 'GET' && $path === '/health') {
        Response::success(200, 'Service Pesanan sehat.', ['status' => 'UP', 'service' => 'service-pesanan']);
        return;
    }

    $controller = new PesananController($obs);

    // 1. GET /pesanan
    if ($method === 'GET' && $path === '/pesanan') {
        $controller->index();
        return;
    }

    // 2. POST /pesanan
    if ($method === 'POST' && $path === '/pesanan') {
        $controller->store();
        return;
    }

    // 3, 4, 5. GET/PUT/DELETE /pesanan/{id}
    if (preg_match('#^/pesanan/([0-9]+)$#', $path, $matches)) {
        $id = (int)$matches[1];

        if ($method === 'GET') {
            $controller->show($id);
            return;
        }
        if ($method === 'PUT') {
            $controller->update($id);
            return;
        }
        if ($method === 'DELETE') {
            $controller->destroy($id);
            return;
        }
    }

    Response::error(404, "Endpoint {$method} {$path} tidak ditemukan di Service Pesanan.");
}
