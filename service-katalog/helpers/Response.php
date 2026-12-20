<?php
/**
 * Helper Response JSON Konsisten untuk Service Katalog Produk.
 */

class Response
{
    private static ?Observability $obs = null;

    public static function setObservability(Observability $obs): void
    {
        self::$obs = $obs;
    }

    public static function json(int $statusCode, bool $success, string $message, $data = null, $errors = null): void
    {
        if (self::$obs !== null) {
            self::$obs->finish($statusCode);
            header('X-Request-Id: ' . self::$obs->getRequestId());
            header('X-Trace-Id: ' . self::$obs->getTraceId());
        }

        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Request-Id, X-Trace-Id, traceparent');

        $payload = [
            'success' => $success,
            'status_code' => $statusCode,
            'message' => $message,
        ];

        if ($success) {
            $payload['data'] = $data;
        } else {
            $payload['errors'] = $errors;
        }

        if (self::$obs !== null) {
            $payload['meta'] = [
                'service' => self::$obs->getServiceName(),
                'request_id' => self::$obs->getRequestId(),
                'trace_id' => self::$obs->getTraceId(),
            ];
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public static function success(int $statusCode, string $message, $data = null): void
    {
        self::json($statusCode, true, $message, $data);
    }

    public static function error(int $statusCode, string $message, $errors = null): void
    {
        self::json($statusCode, false, $message, null, $errors);
    }

    public static function getJsonInput(): ?array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}
