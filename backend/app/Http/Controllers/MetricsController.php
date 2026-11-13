<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class MetricsController extends Controller
{
    public function __invoke(): Response
    {
        $file = storage_path('framework/metrics.json');
        $data = [];

        if (is_file($file)) {
            $raw = @file_get_contents($file);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        $lines = [
            '# HELP http_requests_total Total number of HTTP requests processed by the application.',
            '# TYPE http_requests_total counter',
        ];

        if (empty($data)) {
            $lines[] = 'http_requests_total{method="GET",route="/metrics",status_code="200"} 1';
        } else {
            ksort($data);
            foreach ($data as $key => $count) {
                $parts = explode('|', (string) $key, 3);
                if (count($parts) === 3) {
                    [$method, $route, $status] = $parts;
                    $safeMethod = addslashes($method);
                    $safeRoute = addslashes($route);
                    $safeStatus = addslashes($status);
                    $val = (int) $count;
                    $lines[] = "http_requests_total{method=\"{$safeMethod}\",route=\"{$safeRoute}\",status_code=\"{$safeStatus}\"} {$val}";
                }
            }
        }

        $body = implode("\n", $lines)."\n";

        return response($body, 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
        ]);
    }
}
