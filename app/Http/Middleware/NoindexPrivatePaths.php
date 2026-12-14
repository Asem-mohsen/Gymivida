<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * X-Robots-Tag: noindex for the admin panel (Filament) and other non-public paths, on every
 * response including redirects to the login page and errors. Global middleware, so it also
 * covers routes registered by packages.
 *
 * robots.txt must not block these paths: a crawler only sees the header if it may fetch them.
 */
class NoindexPrivatePaths
{
    public const PATHS = ['admin', 'admin/*', 'filament', 'filament/*', 'livewire/*', 'out/*'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is(...self::PATHS)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
