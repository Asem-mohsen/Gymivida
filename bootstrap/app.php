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
        // Runs before routing: one canonical URL per page (no trailing slash)
        $middleware->prepend(\App\Http\Middleware\RemoveTrailingSlash::class);
        // X-Robots-Tag: noindex on /admin* (Filament) and other non-public paths
        $middleware->append(\App\Http\Middleware\NoindexPrivatePaths::class);

        $middleware->web(append: [
            \App\Http\Middleware\LocaleMiddleware::class,
            \App\Http\Middleware\CaptureAttribution::class,
        ], replace: [
            // Leaves browser-written cookies (gv_consent, _ga*, _fbp, _fbc) and gv_attr readable.
            \Illuminate\Cookie\Middleware\EncryptCookies::class => \App\Http\Middleware\EncryptCookies::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
