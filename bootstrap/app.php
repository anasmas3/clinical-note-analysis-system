<?php

use App\Http\Middleware\ApiKey;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\IdleTimeout;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',   // the simulated FHIR API (FR-40)
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Short names used in routes/web.php
        $middleware->alias([
            'role' => EnsureRole::class,           // FR-07
            'active' => EnsureAccountActive::class, // FR-03, FR-08
            'api.key' => ApiKey::class,             // FR-40
        ]);

        // FR-06: checked on every page, for logged-in users only
        $middleware->web(append: [IdleTimeout::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
