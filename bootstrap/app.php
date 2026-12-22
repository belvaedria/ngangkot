<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'driver.verified' => \App\Http\Middleware\EnsureDriverVerified::class,
            'api.token' => \App\Http\Middleware\AuthenticateApiToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $error) => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (QueryException $error, Request $request) {
            if ($request->is('api/auth/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Layanan akun sedang tidak tersedia. Coba lagi nanti.',
                ], 503);
            }
        });
    })->create();
