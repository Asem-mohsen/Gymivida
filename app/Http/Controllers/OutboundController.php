<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Middleware\CaptureAttribution;
use App\Support\Marketing\AttributionToken;
use App\Support\Marketing\OutboundLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * GET /out/gymivida?to=/path → 302 to gymivida.com/path?gv_at=<token>.
 *
 * The token is built here, at click time, from this visitor's own gv_attr. Only paths on
 * gymivida.com are allowed. The GA cross-domain linker can't decorate a link to this site,
 * so assets/js/analytics-events.js adds _gl to the /out/ link on click and it is passed on.
 */
class OutboundController extends Controller
{
    public function gymivida(Request $request): RedirectResponse
    {
        $base = OutboundLink::base();
        $path = OutboundLink::safePath($request->query('to')) ?? '/';

        [$pathAndQuery, $fragment] = array_pad(explode('#', $path, 2), 2, null);
        $params = [];

        $state = $request->attributes->get(CaptureAttribution::REQUEST_ATTRIBUTE);
        if (is_array($state)) {
            $token = AttributionToken::sign($state, (string) config('services.marketing.attribution_link_secret'));
            if ($token !== null) {
                $params[AttributionToken::QUERY_PARAM] = $token;
            }
        }

        // GA4 cross-domain linker parameter (only present with analytics consent).
        $gl = $request->query('_gl');
        if (is_string($gl) && preg_match('/^[A-Za-z0-9*_.\-~]{1,1024}$/', $gl)) {
            $params['_gl'] = $gl;
        }

        $target = $base . $pathAndQuery;
        if ($params !== []) {
            $target .= (str_contains($pathAndQuery, '?') ? '&' : '?') . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        }
        if ($fragment !== null && $fragment !== '') {
            $target .= '#' . $fragment;
        }

        return redirect()->away($target, 302)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
