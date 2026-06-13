<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
        $middleware->alias([
            'rate.limit' => \App\Http\Middleware\RateLimitMiddleware::class,
            'sliding.window' => \App\Http\Middleware\SlidingWindowMiddleware::class,
            'token.bucket' => \App\Http\Middleware\TokenBucketMiddleware::class,
            'tiered.limit' => \App\Http\Middleware\TieredRateLimitMiddleware::class,
            'optional.auth' => \App\Http\Middleware\OptionalSanctumAuth::class,
            'apikey.limit' => \App\Http\Middleware\ApiKeyRateLimitMiddleware::class,
            'race.demo' => \App\Http\Middleware\RaceConditionMiddleware::class,
            'atomic.limit' => \App\Http\Middleware\AtomicRateLimitMiddleware::class,
            'api.gateway' => \App\Http\Middleware\ApiGatewayMiddleware::class,

        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
