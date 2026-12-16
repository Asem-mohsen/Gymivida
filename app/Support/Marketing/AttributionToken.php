<?php

declare(strict_types=1);

namespace App\Support\Marketing;

/**
 * Cross-domain hand-off token (?gv_at=), shared format with gymivida.com:
 *   payload = base64url(JSON {v: 1, iat: <unix seconds>, ft: <first touch>, lt: <last touch>})
 *   token   = payload . "." . base64url(HMAC-SHA256(payload, ATTRIBUTION_LINK_SECRET))
 * Touches only: no browser IDs, no consent, nothing personal.
 *
 * Rejected (no error, the token is just ignored): empty secret, longer than 4096 characters,
 * not exactly two parts, bad signature (hash_equals), invalid JSON, v !== 1 or a non-integer
 * iat, iat more than 300 s in the future or older than ATTRIBUTION_LINK_TTL (default 3600 s).
 */
final class AttributionToken
{
    public const QUERY_PARAM = 'gv_at';
    public const DEFAULT_TTL_SECONDS = 3600;
    public const MAX_LENGTH = 4096;
    /** Clock skew allowed between the two servers. */
    public const MAX_FUTURE_SECONDS = 300;

    public static function sign(array $state, string $secret, ?int $now = null): ?string
    {
        if ($secret === '') {
            return null;
        }

        $payload = self::b64url((string) json_encode([
            'v' => 1,
            'iat' => $now ?? time(),
            'ft' => $state['first_touch'],
            'lt' => $state['last_touch'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $payload . '.' . self::b64url(hash_hmac('sha256', $payload, $secret, true));
    }

    /**
     * @param  int|null  $ttl  seconds a token stays valid (AttributionToken::ttl()); null = 3600
     * @return array{ft: ?array, lt: ?array}|null the token's touches (re-validated), or null
     *         if it is rejected (see the class comment) or carries no touch
     */
    public static function verify(mixed $token, string $secret, ?int $now = null, ?int $ttl = null): ?array
    {
        if ($secret === '' || ! is_string($token) || strlen($token) > self::MAX_LENGTH
            || ! preg_match('/^([A-Za-z0-9_-]+)\.([A-Za-z0-9_-]+)$/', $token, $m)) {
            return null;
        }

        $expected = self::b64url(hash_hmac('sha256', $m[1], $secret, true));
        if (! hash_equals($expected, $m[2])) {
            return null;
        }

        $data = json_decode((string) base64_decode(strtr($m[1], '-_', '+/'), true), true);
        if (! is_array($data) || ($data['v'] ?? null) !== 1 || ! is_int($data['iat'] ?? null)) {
            return null;
        }

        $age = ($now ?? time()) - $data['iat'];
        if ($age > ($ttl ?? self::DEFAULT_TTL_SECONDS) || $age < -self::MAX_FUTURE_SECONDS) {
            return null;
        }

        $ft = Attribution::sanitizeTouch($data['ft'] ?? null);
        $lt = Attribution::sanitizeTouch($data['lt'] ?? null);

        return $ft === null && $lt === null ? null : ['ft' => $ft, 'lt' => $lt];
    }

    /** ATTRIBUTION_LINK_TTL, or the default when it isn't a positive number. */
    public static function ttl(): int
    {
        $ttl = config('services.marketing.attribution_link_ttl');

        return is_numeric($ttl) && (int) $ttl > 0 ? (int) $ttl : self::DEFAULT_TTL_SECONDS;
    }

    private static function b64url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
