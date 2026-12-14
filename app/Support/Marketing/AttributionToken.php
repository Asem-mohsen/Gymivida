<?php

declare(strict_types=1);

namespace App\Support\Marketing;

/**
 * Cross-domain hand-off token (?gv_at=), shared format with gymivida.com:
 *   payload = base64url(JSON {v: 1, iat: <unix seconds>, ft: <first touch>, lt: <last touch>})
 *   token   = payload . "." . base64url(HMAC-SHA256(payload, ATTRIBUTION_LINK_SECRET))
 * Touches only: no browser IDs, no consent, nothing personal. Valid for one hour.
 */
final class AttributionToken
{
    public const QUERY_PARAM = 'gv_at';
    public const MAX_AGE_SECONDS = 3600;
    private const MAX_LENGTH = 8192;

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
     * @return array{ft: ?array, lt: ?array}|null the token's touches (re-validated), or null
     *         if the signature is bad, the token is older than an hour, or it is malformed
     */
    public static function verify(mixed $token, string $secret, ?int $now = null): ?array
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
        // A minute of clock skew between the two servers is fine.
        if ($age > self::MAX_AGE_SECONDS || $age < -60) {
            return null;
        }

        $ft = Attribution::sanitizeTouch($data['ft'] ?? null);
        $lt = Attribution::sanitizeTouch($data['lt'] ?? null);

        return $ft === null && $lt === null ? null : ['ft' => $ft, 'lt' => $lt];
    }

    private static function b64url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
