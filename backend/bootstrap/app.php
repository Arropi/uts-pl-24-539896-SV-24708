<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\RecordHttpMetrics::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([
            \Illuminate\Database\QueryException::class,
        ]);

        $exceptions->render(function (\Illuminate\Database\QueryException $e, \Illuminate\Http\Request $request) {
            if (! $request->attributes->get('db_failure_logged')) {
                \Illuminate\Support\Facades\Log::channel('stdout')->error('coral_colony.db_failure', [
                    'event' => 'coral_colony.db_failure',
                    'actor' => ['user_id' => 'guest'],
                    'action' => 'store_coral_colony',
                    'reason' => 'database_unreachable_or_query_failed',
                    'exception' => get_class($e),
                    'sql_state' => $e->errorInfo[0] ?? null,
                    'error_code' => $e->errorInfo[1] ?? ($e->getCode() ?: null),
                ]);
            }

            return response()->json([
                'message' => 'Database error occurred.',
            ], 503);
        });

        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, \Illuminate\Http\Request $request) {
            return response()->json([
                'message' => 'Unauthenticated.'
            ], 401);
        });
    })->create();
