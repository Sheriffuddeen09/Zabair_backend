<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        channels: __DIR__.'/../routes/channels.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware) {

        // API middleware
        $middleware->api([
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            \App\Http\Middleware\UpdateLastSeen::class,
        ]);

        // Web middleware
        $middleware->web([
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        ]);

        // Global middleware: CORS must run early
        $middleware->prepend(
            \Illuminate\Http\Middleware\HandleCors::class
        );

        $middleware->append(
            \App\Http\Middleware\CrossOriginIsolation::class
        );

        // Disable CSRF for API routes
        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);
    })

    ->withSchedule(function (Schedule $schedule) {

        $schedule->command('messages:delete-expired')
            ->everyMinute();

    })

    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
