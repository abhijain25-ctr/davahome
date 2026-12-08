<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->prepend(\App\Http\Middleware\SetRoleSessionCookieMiddleware::class);
        $middleware->validateCsrfTokens(except: [
            'billing',
            'billing/*',
            'billing-new/*',
            'billing/search/*',
            'billing/live-*',
            'billing/api/*',
            'sale-invoice/*',
            'deliveries/*',
            'deliveries/fulfillment/*',
            'cart/*',
            'checkout/*',
            'api/v1/*',
            'admin/orders/*',
        ]);
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'prevent-back-history' => \App\Http\Middleware\PreventBackHistoryMiddleware::class,
            'check-inactivity' => \App\Http\Middleware\CheckInactivityTimeoutMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
