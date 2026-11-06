<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
        ];

        $failed = array_keys(array_filter($checks, fn ($c) => $c['status'] !== 'ok'));
        $healthy = empty($failed);

        if (! $healthy) {
            Log::channel('stdout')->error('health.check_failed', [
                'event' => 'health.check_failed',
                'actor' => 'system',
                'action' => 'healthcheck',
                'reason' => 'component_unhealthy',
                'failed_components' => $failed,
                'details' => array_map(fn ($c) => $c['error'] ?? null, $checks),
            ]);
        }

        return response()->json([
            'status' => $healthy ? 'healthy' : 'unhealthy',
            'failed' => $failed,
            'checks' => $checks,
            'time' => now()->toIso8601String(),
        ], $healthy ? 200 : 503);
    }

    private function checkDatabase(): array
    {
        try {
            DB::select('SELECT 1');

            return ['status' => 'ok'];
        } catch (\Throwable $e) {
            return ['status' => 'fail', 'error' => get_class($e)];
        }
    }

    private function checkCache(): array
    {
        try {
            $key = 'health:probe';
            $value = bin2hex(random_bytes(4));
            Cache::put($key, $value, 10);
            $read = Cache::get($key);
            Cache::forget($key);

            return $read === $value
                ? ['status' => 'ok']
                : ['status' => 'fail', 'error' => 'cache_read_mismatch'];
        } catch (\Throwable $e) {
            return ['status' => 'fail', 'error' => get_class($e)];
        }
    }
}
