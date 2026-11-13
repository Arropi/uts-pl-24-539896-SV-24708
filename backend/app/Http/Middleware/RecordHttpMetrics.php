<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordHttpMetrics
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $method = strtoupper($request->method());
            $routeUri = $request->route()?->uri();
            $route = $routeUri !== null
                ? ($routeUri === '/' ? '/' : '/'.ltrim($routeUri, '/'))
                : '/unmatched';
            $status = (string) $response->getStatusCode();

            $file = storage_path('framework/metrics.json');
            $fp = @fopen($file, 'c+');
            if ($fp !== false) {
                if (flock($fp, LOCK_EX)) {
                    $raw = stream_get_contents($fp);
                    $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
                    if (! is_array($data)) {
                        $data = [];
                    }

                    $key = "{$method}|{$route}|{$status}";
                    $data[$key] = (int) ($data[$key] ?? 0) + 1;

                    ftruncate($fp, 0);
                    rewind($fp);
                    fwrite($fp, json_encode($data));
                    fflush($fp);
                    flock($fp, LOCK_UN);
                }
                fclose($fp);
            }
        } catch (\Throwable) {
            // Never disrupt application responses if metrics recording fails
        }

        return $response;
    }
}
