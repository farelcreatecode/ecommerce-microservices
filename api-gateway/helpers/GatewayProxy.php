<?php
/**
 * Helper Proxy HTTP untuk API Gateway.
 * Meneruskan HTTP method, header, query string, dan request body ke microservice tujuan.
 */

class GatewayProxy
{
    public static function forward(string $targetBaseUrl, string $targetServiceName, Observability $obs, int $timeout = 5): void
    {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';
        $queryString = $_SERVER['QUERY_STRING'] ?? '';

        $targetUrl = rtrim($targetBaseUrl, '/') . $path;
        if ($queryString !== '') {
            $targetUrl .= '?' . $queryString;
        }

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $rawBody = file_get_contents('php://input');

        // Kumpulkan header dari client yang relevan untuk diteruskan
        $forwardHeaders = $obs->getPropagationHeaders();
        $incomingHeaders = self::getIncomingHeaders();

        $allowedForward = ['authorization', 'content-type', 'accept'];
        foreach ($allowedForward as $headerName) {
            if (isset($incomingHeaders[$headerName]) && $incomingHeaders[$headerName] !== '') {
                $forwardHeaders[] = ucfirst($headerName) . ': ' . $incomingHeaders[$headerName];
            }
        }
        $forwardHeaders[] = 'X-Forwarded-By: api-gateway';

        $ch = curl_init($targetUrl);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => $forwardHeaders,
        ];

        if (!in_array($method, ['GET', 'HEAD'], true) && $rawBody !== false && $rawBody !== '') {
            $options[CURLOPT_POSTFIELDS] = $rawBody;
        }

        curl_setopt_array($ch, $options);
        $responseBody = curl_exec($ch);
        $curlError = curl_error($ch);
        $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'application/json; charset=utf-8';
        curl_close($ch);

        // Tangani microservice yang tidak tersedia / mati
        if ($responseBody === false || $curlError !== '') {
            $obs->finish(503, $targetServiceName);
            self::sendCorsHeaders();
            http_response_code(503);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Request-Id: ' . $obs->getRequestId());
            header('X-Trace-Id: ' . $obs->getTraceId());
            header('X-Gateway: ecommerce-api-gateway');

            echo json_encode([
                'success' => false,
                'status_code' => 503,
                'message' => "Service '{$targetServiceName}' sedang tidak tersedia.",
                'errors' => $curlError ?: 'Connection refused',
                'meta' => [
                    'service' => 'api-gateway',
                    'target_service' => $targetServiceName,
                    'request_id' => $obs->getRequestId(),
                    'trace_id' => $obs->getTraceId(),
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            return;
        }

        $obs->finish($statusCode, $targetServiceName);

        self::sendCorsHeaders();
        http_response_code($statusCode);
        header('Content-Type: ' . $contentType);
        header('X-Request-Id: ' . $obs->getRequestId());
        header('X-Trace-Id: ' . $obs->getTraceId());
        header('X-Gateway: ecommerce-api-gateway');
        header('X-Target-Service: ' . $targetServiceName);

        echo $responseBody;
    }

    public static function sendJson(int $statusCode, array $payload, Observability $obs): void
    {
        $obs->finish($statusCode, 'api-gateway');
        self::sendCorsHeaders();
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Request-Id: ' . $obs->getRequestId());
        header('X-Trace-Id: ' . $obs->getTraceId());
        header('X-Gateway: ecommerce-api-gateway');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public static function sendCorsHeaders(): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Request-Id, X-Trace-Id, traceparent');
    }

    private static function getIncomingHeaders(): array
    {
        $headers = [];
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                $headers[strtolower($k)] = $v;
            }
        }
        foreach ($_SERVER as $k => $v) {
            if (strpos($k, 'HTTP_') === 0) {
                $name = strtolower(str_replace('_', '-', substr($k, 5)));
                $headers[$name] = $v;
            } elseif (in_array($k, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $name = strtolower(str_replace('_', '-', $k));
                $headers[$name] = $v;
            }
        }
        return $headers;
    }
}
