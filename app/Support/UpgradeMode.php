<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * "Upgrade mode" of the pricing section: a gym's dashboard on gymivida.com (Update Plan)
 * opens /{locale}?upgrade_token=… or /{locale}/pricing?upgrade_token=…. Only then are the
 * upgrade bar, upgrade buttons and upgrade script rendered; public pages never contain them.
 *
 * The token is checked by gymivida.com (validate-token), not here: this only decides what
 * to render. Such a response is personal, so it is never cached or indexed.
 */
final class UpgradeMode
{
    public const QUERY_PARAM = 'upgrade_token';

    public static function fromRequest(Request $request): bool
    {
        $token = $request->query(self::QUERY_PARAM);

        return is_string($token) && trim($token) !== '' && strlen($token) <= 2048;
    }

    /**
     * Render $view with $upgradeMode set, adding no-store / noindex headers in upgrade mode.
     */
    public static function respond(Request $request, string $view, array $data = []): Response
    {
        $upgradeMode = self::fromRequest($request);
        $response = response()->view($view, $data + ['upgradeMode' => $upgradeMode]);

        if ($upgradeMode) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        return $response;
    }
}
