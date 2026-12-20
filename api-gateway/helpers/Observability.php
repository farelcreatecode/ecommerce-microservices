<?php
/**
 * Helper Observability untuk API Gateway.
 * Menghasilkan Request ID & Root Trace ID (W3C traceparent) lalu meneruskannya ke microservices.
 */

class Observability
{
    private string $serviceName;
    private float $startTime;
    private string $traceId;
    private string $spanId;
    private ?string $parentSpanId;
    private string $requestId;
    private string $method;
    private string $path;

    private const DURATION_BUCKETS = [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0];

    public function __construct(string $serviceName = 'api-gateway')
    {
        $this->serviceName = $serviceName;
        $this->startTime = microtime(true);
        $this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $this->path = parse_url($uri, PHP_URL_PATH) ?: '/';

        $this->initTraceContext();
    }

    private function initTraceContext(): void
    {
        $headers = $this->getNormalizedHeaders();

        $this->requestId = $headers['x-request-id'] ?? ('req-' . bin2hex(random_bytes(8)));
        $this->spanId = bin2hex(random_bytes(8));
        $this->parentSpanId = null;
        $this->traceId = '';

        if (!empty($headers['traceparent'])) {
            $parts = explode('-', trim($headers['traceparent']));
            if (count($parts) >= 3 && strlen($parts[1]) === 32 && strlen($parts[2]) === 16) {
                $this->traceId = $parts[1];
                $this->parentSpanId = $parts[2];
            }
        }

        if ($this->traceId === '' && !empty($headers['x-trace-id'])) {
            $this->traceId = preg_replace('/[^a-fA-F0-9]/', '', $headers['x-trace-id']);
            if (strlen($this->traceId) < 16) {
                $this->traceId = '';
            }
        }

        if ($this->traceId === '') {
            $this->traceId = bin2hex(random_bytes(16));
        }
    }

    public function getTraceId(): string
    {
        return $this->traceId;
    }

    public function getSpanId(): string
    {
        return $this->spanId;
    }

    public function getRequestId(): string
    {
        return $this->requestId;
    }

    public function getServiceName(): string
    {
        return $this->serviceName;
    }

    public function getPropagationHeaders(): array
    {
        return [
            'traceparent: 00-' . $this->traceId . '-' . $this->spanId . '-01',
            'X-Trace-Id: ' . $this->traceId,
            'X-Parent-Span-Id: ' . $this->spanId,
            'X-Request-Id: ' . $this->requestId,
        ];
    }

    public function finish(int $statusCode, ?string $targetService = null): void
    {
        // Hindari mencatat polling UI internal atau scrape /metrics agar statistik API tetap akurat
        if (in_array($this->path, ['/metrics', '/metrics/summary', '/traces', '/health', '/', '/dashboard', '/dashboard/app.js', '/docs', '/documentation/openapi.yaml'], true)) {
            return;
        }

        $durationSec = max(0.0001, microtime(true) - $this->startTime);
        $this->recordMetrics($statusCode, $durationSec);
        $this->recordSpan($statusCode, $durationSec, $targetService);
    }

    private function recordMetrics(int $statusCode, float $durationSec): void
    {
        $dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'monitoring' . DIRECTORY_SEPARATOR . 'metrics_data';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $file = $dir . DIRECTORY_SEPARATOR . $this->serviceName . '.json';
        $fp = @fopen($file, 'c+');
        if ($fp === false) {
            return;
        }

        if (flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $data = $raw ? json_decode($raw, true) : null;
            if (!is_array($data)) {
                $data = [
                    'service' => $this->serviceName,
                    'total_requests' => 0,
                    'by_status' => [],
                    'by_method' => [],
                    'errors_total' => 0,
                    'errors_by_status' => [],
                    'duration_sum' => 0.0,
                    'duration_count' => 0,
                    'duration_buckets' => array_fill_keys(array_map('strval', self::DURATION_BUCKETS), 0),
                ];
            }

            $statusKey = (string)$statusCode;
            $methodKey = strtoupper($this->method);

            $data['total_requests'] = ($data['total_requests'] ?? 0) + 1;
            $data['by_status'][$statusKey] = ($data['by_status'][$statusKey] ?? 0) + 1;
            $data['by_method'][$methodKey] = ($data['by_method'][$methodKey] ?? 0) + 1;

            if ($statusCode >= 400) {
                $data['errors_total'] = ($data['errors_total'] ?? 0) + 1;
                $data['errors_by_status'][$statusKey] = ($data['errors_by_status'][$statusKey] ?? 0) + 1;
            }

            $data['duration_sum'] = ($data['duration_sum'] ?? 0.0) + $durationSec;
            $data['duration_count'] = ($data['duration_count'] ?? 0) + 1;

            foreach (self::DURATION_BUCKETS as $le) {
                $bKey = (string)$le;
                if (!isset($data['duration_buckets'][$bKey])) {
                    $data['duration_buckets'][$bKey] = 0;
                }
                if ($durationSec <= $le) {
                    $data['duration_buckets'][$bKey]++;
                }
            }

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($data, JSON_PRETTY_PRINT));
            fflush($fp);
            flock($fp, LOCK_UN);
        }

        fclose($fp);
    }

    private function recordSpan(int $statusCode, float $durationSec, ?string $targetService): void
    {
        $dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'monitoring' . DIRECTORY_SEPARATOR . 'traces';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $file = $dir . DIRECTORY_SEPARATOR . 'traces.jsonl';
        $span = [
            'trace_id' => $this->traceId,
            'span_id' => $this->spanId,
            'parent_span_id' => $this->parentSpanId,
            'request_id' => $this->requestId,
            'service' => $this->serviceName,
            'target_service' => $targetService,
            'operation' => $this->method . ' ' . $this->path,
            'http_method' => $this->method,
            'http_path' => $this->path,
            'http_status_code' => $statusCode,
            'start_time_unix_ms' => (int)round($this->startTime * 1000),
            'duration_ms' => round($durationSec * 1000, 3),
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z', (int)$this->startTime),
        ];

        @file_put_contents($file, json_encode($span) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    public function renderPrometheusMetrics(): string
    {
        $file = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'monitoring' . DIRECTORY_SEPARATOR . 'metrics_data' . DIRECTORY_SEPARATOR . $this->serviceName . '.json';
        $data = [
            'total_requests' => 0,
            'by_status' => [],
            'by_method' => [],
            'errors_total' => 0,
            'errors_by_status' => [],
            'duration_sum' => 0.0,
            'duration_count' => 0,
            'duration_buckets' => array_fill_keys(array_map('strval', self::DURATION_BUCKETS), 0),
        ];

        if (file_exists($file)) {
            $parsed = json_decode((string)file_get_contents($file), true);
            if (is_array($parsed)) {
                $data = array_merge($data, $parsed);
            }
        }

        $svc = $this->serviceName;
        $lines = [];

        $lines[] = '# HELP http_requests_total Total seluruh HTTP request yang masuk';
        $lines[] = '# TYPE http_requests_total counter';
        $lines[] = "http_requests_total{service=\"{$svc}\"} " . (int)$data['total_requests'];

        $lines[] = '# HELP http_requests_by_status_total Total HTTP request berdasarkan status code';
        $lines[] = '# TYPE http_requests_by_status_total counter';
        foreach ($data['by_status'] as $status => $count) {
            $lines[] = "http_requests_by_status_total{service=\"{$svc}\",status_code=\"{$status}\"} " . (int)$count;
        }

        $lines[] = '# HELP http_requests_by_service_total Total HTTP request berdasarkan service dan method';
        $lines[] = '# TYPE http_requests_by_service_total counter';
        foreach ($data['by_method'] as $method => $count) {
            $lines[] = "http_requests_by_service_total{service=\"{$svc}\",method=\"{$method}\"} " . (int)$count;
        }

        $lines[] = '# HELP http_errors_total Total HTTP error (status code >= 400)';
        $lines[] = '# TYPE http_errors_total counter';
        $lines[] = "http_errors_total{service=\"{$svc}\"} " . (int)$data['errors_total'];

        $lines[] = '# HELP http_request_duration_seconds Durasi pemrosesan HTTP request dalam detik';
        $lines[] = '# TYPE http_request_duration_seconds histogram';
        foreach (self::DURATION_BUCKETS as $le) {
            $bKey = (string)$le;
            $val = (int)($data['duration_buckets'][$bKey] ?? 0);
            $lines[] = "http_request_duration_seconds_bucket{service=\"{$svc}\",le=\"{$bKey}\"} {$val}";
        }
        $lines[] = "http_request_duration_seconds_bucket{service=\"{$svc}\",le=\"+Inf\"} " . (int)$data['duration_count'];
        $lines[] = "http_request_duration_seconds_sum{service=\"{$svc}\"} " . number_format((float)$data['duration_sum'], 6, '.', '');
        $lines[] = "http_request_duration_seconds_count{service=\"{$svc}\"} " . (int)$data['duration_count'];

        return implode("\n", $lines) . "\n";
    }

    public function getAllMetricsSummary(): array
    {
        $dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'monitoring' . DIRECTORY_SEPARATOR . 'metrics_data';
        $services = ['api-gateway', 'service-katalog', 'service-pesanan', 'service-pembayaran'];
        $summary = [];

        foreach ($services as $svc) {
            $file = $dir . DIRECTORY_SEPARATOR . $svc . '.json';
            if (file_exists($file)) {
                $decoded = json_decode((string)file_get_contents($file), true);
                if (is_array($decoded)) {
                    $summary[$svc] = $decoded;
                    continue;
                }
            }
            $summary[$svc] = [
                'service' => $svc,
                'total_requests' => 0,
                'by_status' => [],
                'errors_total' => 0,
                'duration_sum' => 0,
                'duration_count' => 0,
            ];
        }

        return $summary;
    }

    public function getRecentTraces(int $limit = 20): array
    {
        $file = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'monitoring' . DIRECTORY_SEPARATOR . 'traces' . DIRECTORY_SEPARATOR . 'traces.jsonl';
        if (!file_exists($file)) {
            return [];
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) {
            return [];
        }

        $grouped = [];
        foreach ($lines as $line) {
            $span = json_decode($line, true);
            if (!is_array($span) || empty($span['trace_id'])) {
                continue;
            }
            $tid = $span['trace_id'];
            if (!isset($grouped[$tid])) {
                $grouped[$tid] = [
                    'trace_id' => $tid,
                    'started_at' => $span['timestamp'] ?? '',
                    'start_time_unix_ms' => $span['start_time_unix_ms'] ?? 0,
                    'spans' => [],
                ];
            }
            $grouped[$tid]['spans'][] = $span;
        }

        // Urutkan trace terbaru di atas
        $traces = array_values($grouped);
        usort($traces, fn($a, $b) => ($b['start_time_unix_ms'] ?? 0) <=> ($a['start_time_unix_ms'] ?? 0));

        return array_slice($traces, 0, $limit);
    }

    private function getNormalizedHeaders(): array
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
            }
        }
        return $headers;
    }
}
