<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Marketing\Attribution;
use App\Support\Marketing\AttributionToken;
use App\Support\Marketing\Consent;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the gv_attr cookie (first / last marketing touch) up to date on every web request.
 *
 * - Page views (GET, not XHR) can add a touch: from UTMs, click IDs or an external referrer
 *   (Attribution::touchFromVisit), and from a ?gv_at= hand-off token signed by gymivida.com.
 * - Click IDs are stored only with marketing consent. Before the visitor has answered the
 *   banner they wait in the server session; marketing consent moves them into gv_attr, and
 *   refusing marketing (or the session ending) discards them. Withdrawing marketing consent
 *   removes stored click IDs.
 * - The resulting state is also put on the request for AttributionPayload, so a form posted
 *   right after the visitor accepts the banner already carries the click IDs.
 * - A page view with ?gv_at= is answered with a 302 to the same URL without it (valid token
 *   or not), so the token doesn't stay in the address bar, in analytics or in shared links.
 *   With no ATTRIBUTION_LINK_SECRET, gv_at is ignored completely: no merge, no redirect.
 *
 * Pages run through here on every request: there is no page cache in front of this site
 * (responses are "Cache-Control: no-cache, private"). Varnish is installed on the server but
 * not used for this site; if it ever is, its default VCL strips utm_* / gclid / fbclid
 * from the URL and this middleware would no longer see them.
 */
class CaptureAttribution
{
    public const REQUEST_ATTRIBUTE = 'gv_attr_state';
    private const SESSION_PENDING = 'attribution.pending_click_ids';
    private const MAX_PENDING = 2;

    public function handle(Request $request, Closure $next): Response
    {
        $cookie = null;
        try {
            $cookie = $this->capture($request);
        } catch (\Throwable $e) {
            // Attribution must never break a page.
            report($e);
        }

        $response = $this->shouldStripHandOff($request)
            ? $this->redirectWithoutHandOff($request)
            : $next($request);

        // Set on this response only (not Cookie::queue, whose queue is shared by the process).
        if ($cookie !== null) {
            $response->headers->setCookie($cookie);
        }

        return $response;
    }

    private function capture(Request $request): ?SymfonyCookie
    {
        $consent = Consent::fromCookie($request->cookie(Consent::COOKIE));
        $raw = $request->cookie(Attribution::COOKIE);
        $state = Attribution::decode($raw);
        $session = $request->hasSession() ? $request->session() : null;

        if ($this->isPageView($request)) {
            $secret = (string) config('services.marketing.attribution_link_secret');
            $handOff = AttributionToken::verify($request->query(AttributionToken::QUERY_PARAM), $secret, ttl: AttributionToken::ttl());
            if ($handOff !== null) {
                $first = $this->withConsent($handOff['ft'], $consent, $session, isFirst: true);
                $last = $this->withConsent($handOff['lt'], $consent, $session, isFirst: false);
                $state = Attribution::mergeHandOff($state, $first, $last);
            }

            $touch = Attribution::touchFromVisit(
                $request->query(),
                $request->headers->get('referer'),
                $request->getPathInfo(),
                [$request->getHost(), (string) parse_url((string) config('app.gymivida_website'), PHP_URL_HOST)],
            );
            if ($touch !== null) {
                $touch = $this->withConsent($touch, $consent, $session, isFirst: $state === null);
                $state = Attribution::merge($state, $touch);
            }
        }

        if ($session !== null && $session->has(self::SESSION_PENDING)) {
            if ($consent->marketing && $state !== null) {
                $state = $this->applyPending($state, (array) $session->get(self::SESSION_PENDING));
                $session->forget(self::SESSION_PENDING);
            } elseif ($consent->refusedMarketing()) {
                $session->forget(self::SESSION_PENDING);
            }
        }

        if ($state !== null && ! $consent->marketing) {
            $state = Attribution::stateWithoutClickIds($state);
        }

        $request->attributes->set(self::REQUEST_ATTRIBUTE, $state);

        if ($state === null) {
            return null;
        }

        $encoded = Attribution::encode($state);

        return $encoded === $raw ? null : cookie(
            Attribution::COOKIE,
            $encoded,
            Attribution::COOKIE_MINUTES,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        );
    }

    private function shouldStripHandOff(Request $request): bool
    {
        return $this->isPageView($request)
            && $request->query->has(AttributionToken::QUERY_PARAM)
            && (string) config('services.marketing.attribution_link_secret') !== '';
    }

    /**
     * 302 to the same URL with every other query parameter kept as it was sent. Each pair is
     * parsed as PHP parses it (gv.at, gv_at[] also become gv_at), so the redirect never loops.
     */
    private function redirectWithoutHandOff(Request $request): Response
    {
        $kept = array_filter(
            explode('&', (string) $request->server('QUERY_STRING')),
            function (string $pair) {
                parse_str($pair, $parsed);

                return $pair !== '' && ! array_key_exists(AttributionToken::QUERY_PARAM, $parsed);
            },
        );

        return redirect()->to($request->url() . ($kept ? '?' . implode('&', $kept) : ''), 302)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex');
    }

    private function isPageView(Request $request): bool
    {
        return $request->isMethod('GET') && ! $request->ajax() && ! $request->expectsJson();
    }

    /** Without marketing consent, hold a touch's click IDs in the session instead of the cookie. */
    private function withConsent(?array $touch, Consent $consent, $session, bool $isFirst): ?array
    {
        if ($touch === null || $consent->marketing) {
            return $touch;
        }

        $ids = Attribution::clickIds($touch);
        if ($ids !== [] && $session !== null && ! $consent->refusedMarketing()) {
            $pending = (array) $session->get(self::SESSION_PENDING, []);
            $pending[] = ['key' => Attribution::key($touch), 'first' => $isFirst, 'ids' => $ids];
            $session->put(self::SESSION_PENDING, array_slice($pending, -self::MAX_PENDING));
        }

        return Attribution::withoutClickIds($touch);
    }

    private function applyPending(array $state, array $pending): array
    {
        foreach ($pending as $entry) {
            if (! is_array($entry) || ! is_array($entry['ids'] ?? null)) {
                continue;
            }
            $ids = array_intersect_key($entry['ids'], array_flip(Attribution::CLICK_IDS));
            $key = (string) ($entry['key'] ?? '');

            foreach (($entry['first'] ?? false) ? ['first_touch', 'last_touch'] : ['last_touch'] as $slot) {
                if (Attribution::key($state[$slot]) === $key) {
                    $state[$slot] = array_merge($state[$slot], $ids);
                }
            }
        }

        // Same rules as the cookie: re-validate what came out of the session.
        $first = Attribution::sanitizeTouch($state['first_touch']);
        $last = Attribution::sanitizeTouch($state['last_touch']);

        return $first && $last ? ['v' => 1, 'first_touch' => $first, 'last_touch' => $last] : $state;
    }
}
