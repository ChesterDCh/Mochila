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
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'pow' => \App\Http\Middleware\VerifyProofOfWork::class,
        ]);

        // Force JSON responses for API routes
        $middleware->api(prepend: [
            \Illuminate\Http\Middleware\HandleCors::class,
        ]);

        // Bitácora: registra la actividad de administradores/moderadores en el panel
        $middleware->api(append: [
            \App\Http\Middleware\LogDashboardActivity::class,
            // Rechaza subidas de archivos si el disco alcanzaría LIMIT_DISK
            \App\Http\Middleware\EnsureDiskCapacity::class,
        ]);
        
        // Ensure API routes always accept JSON
        $middleware->prependToGroup('api', [
            \Illuminate\Http\Middleware\ValidatePostSize::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Force JSON responses for API routes on exceptions
        $exceptions->shouldRenderJsonWhen(function ($request, Throwable $e) {
            if ($request->is('api/*')) {
                return true;
            }
            return $request->expectsJson();
        });
    })->create();
