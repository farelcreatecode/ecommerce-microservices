<?php
/**
 * Konfigurasi Pemetaan Service Backend untuk API Gateway.
 */

require_once __DIR__ . '/env.php';

return [
    'services' => [
        'katalog' => [
            'name' => 'service-katalog',
            'url' => rtrim((string)envValue('SERVICE_KATALOG_URL', 'http://localhost:8001'), '/'),
            'prefix' => '/produk',
        ],
        'pesanan' => [
            'name' => 'service-pesanan',
            'url' => rtrim((string)envValue('SERVICE_PESANAN_URL', 'http://localhost:8002'), '/'),
            'prefix' => '/pesanan',
        ],
        'pembayaran' => [
            'name' => 'service-pembayaran',
            'url' => rtrim((string)envValue('SERVICE_PEMBAYARAN_URL', 'http://localhost:8003'), '/'),
            'prefix' => '/pembayaran',
        ],
    ],
    'timeout' => (int)envValue('HTTP_TIMEOUT', '5'),
];
