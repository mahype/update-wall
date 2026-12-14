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
        $middleware->encryptCookies(except: ['dashboard_per_page']);

        // Honour X-Forwarded-* headers from reverse proxies (nginx, Traefik, Nginx Proxy Manager, ...)
        // so that generated URLs and redirects use the public scheme/host instead of the upstream's.
        // TRUSTED_PROXIES: comma-separated IPs/CIDRs, "*" for all (default), empty/"false" to disable.
        $trustedProxies = env('TRUSTED_PROXIES', '*');
        if ($trustedProxies !== null && $trustedProxies !== '' && $trustedProxies !== false && $trustedProxies !== 'false') {
            $middleware->trustProxies(
                at: $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies)),
            );
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function ($request, $e) {
            return $request->is('api/*') || $request->expectsJson();
        });
    })->create();
