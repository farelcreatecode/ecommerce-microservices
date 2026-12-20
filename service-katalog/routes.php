<?php
/**
 * Definisi Routing untuk Service Katalog Produk (5 REST API Endpoint).
 */

require_once __DIR__ . '/controllers/ProdukController.php';
require_once __DIR__ . '/helpers/Response.php';

function dispatchKatalogRoute(string $method, string $path, Observability $obs): void
{
    // Endpoint observabilitas Prometheus & Health Check
    if ($method === 'GET' && $path === '/metrics') {
        header('Content-Type: text/plain; version=0.0.4; charset=utf-8');
        echo $obs->renderPrometheusMetrics();
        return;
    }

    if ($method === 'GET' && $path === '/health') {
        Response::success(200, 'Service Katalog Produk sehat.', ['status' => 'UP', 'service' => 'service-katalog']);
        return;
    }

    $controller = new ProdukController();

    // 1. GET /produk
    if ($method === 'GET' && $path === '/produk') {
        $controller->index();
        return;
    }

    // 2. POST /produk
    if ($method === 'POST' && $path === '/produk') {
        $controller->store();
        return;
    }

    // 3, 4, 5. GET/PUT/DELETE /produk/{id}
    if (preg_match('#^/produk/([0-9]+)$#', $path, $matches)) {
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

    Response::error(404, "Endpoint {$method} {$path} tidak ditemukan di Service Katalog Produk.");
}
