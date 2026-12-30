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
        // The web server on this machine passes the visitor's address: without it, visitors share one rate limit.
        $middleware->trustProxies(at: '127.0.0.1', headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR);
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
        // The GET-only Route::fallback (branded 404) "matches" any path, which would turn a POST
        // to an unknown URL into a 405. Keep it a 404 unless a real route has that path.
        $exceptions->map(function (\Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException $e) {
            $request = request();
            foreach (\Illuminate\Support\Facades\Route::getRoutes()->getRoutes() as $route) {
                if (! $route->isFallback && $route->matches($request, false)) {
                    return $e;
                }
            }

            return new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('', $e);
        });
    })->create();
