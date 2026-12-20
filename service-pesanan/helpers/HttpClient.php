<?php
/**
 * HTTP Client berbasis cURL PHP untuk komunikasi antar-service.
 * Otomatis meneruskan header tracing (traceparent, X-Trace-Id, X-Request-Id).
 */

class HttpClient
{
    public static function request(
        string $method,
        string $url,
        ?array $body = null,
        array $headers = [],
        ?Observability $obs = null,
        int $timeout = 5
    ): array {
        $ch = curl_init($url);

        $requestHeaders = array_merge(
            ['Accept: application/json'],
            $obs ? $obs->getPropagationHeaders() : [],
            $headers
        );

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => $requestHeaders,
        ];

        if ($body !== null) {
            $jsonBody = json_encode($body);
            $requestHeaders[] = 'Content-Type: application/json';
            $options[CURLOPT_HTTPHEADER] = $requestHeaders;
            $options[CURLOPT_POSTFIELDS] = $jsonBody;
        }

        curl_setopt_array($ch, $options);

        $responseBody = curl_exec($ch);
        $curlError = curl_error($ch);
        $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($responseBody === false || $curlError !== '') {
            return [
                'ok' => false,
                'status_code' => 503,
                'body' => null,
                'json' => null,
                'error' => $curlError ?: 'Gagal terhubung ke service tujuan.',
            ];
        }

        $decoded = json_decode($responseBody, true);

        return [
            'ok' => $statusCode >= 200 && $statusCode < 300,
            'status_code' => $statusCode,
            'body' => $responseBody,
            'json' => is_array($decoded) ? $decoded : null,
            'error' => null,
        ];
    }
}
