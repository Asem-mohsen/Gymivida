<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 301 "/en/faq/" → "/en/faq" so each page has one URL.
 *
 * public/.htaccess does this on Apache, but the site runs on nginx, where
 * both forms returned 200 (duplicate URLs). Only GET/HEAD are redirected.
 */
class RemoveTrailingSlash
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->getPathInfo();

        if ($path !== '/' && str_ends_with($path, '/') && $request->isMethodSafe()) {
            $target = $request->getSchemeAndHttpHost().$request->getBaseUrl().rtrim($path, '/');
            $query = $request->getQueryString();

            return redirect()->to($query ? $target.'?'.$query : $target, 301);
        }

        return $next($request);
    }
}
