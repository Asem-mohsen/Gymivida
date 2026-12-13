<?php

declare(strict_types=1);

namespace App\Support\Marketing;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Marketing touches (where a visit came from) and the gv_attr cookie:
 * {"v":1,"first_touch":{...},"last_touch":{...}}, 90 days.
 *
 * Rules (shared with gymivida.com, see the attribution API contract):
 * - A new touch needs utm_source, a click ID, or an external referrer. Direct visits,
 *   internal navigation, /en <-> /ar switches, gymivida hosts and payment / sign-in
 *   hosts are not touches.
 * - first_touch is written once. last_touch is replaced only by a touch with a different
 *   source / medium / campaign; the same campaign again only fills in new click IDs.
 * - Nothing personal is stored: UTM values that look like an email or phone are dropped.
 * - Click IDs are stored only with marketing consent; CaptureAttribution enforces that.
 */
final class Attribution
{
    public const COOKIE = 'gv_attr';
    public const COOKIE_MINUTES = 60 * 24 * 90;

    public const UTM_FIELDS = ['source', 'medium', 'campaign', 'content', 'term'];
    public const CLICK_IDS = ['gclid', 'gbraid', 'wbraid', 'fbclid'];
    private const GOOGLE_CLICK_IDS = ['gclid', 'gbraid', 'wbraid'];

    /** Referrers that never start a touch (exact host or any subdomain). */
    private const IGNORED_REFERRER_DOMAINS = [
        'gymivida.com',
        'gymivida.pyraven.com',
        'paymob.com',
        'checkout.stripe.com',
        'fawry.com',
        'accounts.google.com',
        'appleid.apple.com',
    ];

    private const UTM_MAX = 150;
    private const CLICK_ID_MAX = 300;
    private const PATH_MAX = 255;
    /** Browsers drop cookies over 4096 bytes; leave room for the name and attributes. */
    private const COOKIE_MAX_BYTES = 3800;

    /**
     * The touch for this page view, or null when the visit is not a new touch.
     */
    /**
     * @param  array<string, mixed>  $query
     * @param  list<string>  $internalHosts  this site and gymivida.com as configured (staging hosts)
     */
    public static function touchFromVisit(array $query, ?string $referer, string $path, array $internalHosts, ?DateTimeInterface $now = null): ?array
    {
        $utm = [];
        foreach (self::UTM_FIELDS as $field) {
            $utm[$field] = self::cleanUtm($query['utm_' . $field] ?? null);
        }

        $clickIds = [];
        foreach (self::CLICK_IDS as $id) {
            $clickIds[$id] = self::cleanClickId($query[$id] ?? null);
        }

        $refererHost = self::hostOf($referer);
        $external = $refererHost !== null && ! self::isIgnoredHost($refererHost, $internalHosts);
        $hasClickId = array_filter($clickIds) !== [];

        if ($utm['source'] === null && ! $hasClickId && ! $external) {
            return null;
        }

        if ($utm['source'] === null) {
            if (array_filter(array_intersect_key($clickIds, array_flip(self::GOOGLE_CLICK_IDS))) !== []) {
                $utm['source'] = 'google';
                $utm['medium'] ??= 'cpc';
            } elseif ($clickIds['fbclid'] !== null) {
                $utm['source'] = $refererHost !== null && self::hostIs($refererHost, 'instagram.com') ? 'instagram' : 'facebook';
            } else {
                $utm['source'] = self::referralSource($refererHost);
                $utm['medium'] ??= 'referral';
            }
        }

        return [
            ...$utm,
            ...$clickIds,
            'landing_page' => self::cleanPath($path),
            'referrer' => $external ? self::origin($referer) : null,
            'captured_at' => self::timestamp($now),
        ];
    }

    /**
     * Add a touch to the stored state with the first/last-touch rules.
     *
     * @param  array{v: int, first_touch: array, last_touch: array}|null  $state
     * @return array{v: int, first_touch: array, last_touch: array}
     */
    public static function merge(?array $state, array $touch): array
    {
        if ($state === null) {
            return ['v' => 1, 'first_touch' => $touch, 'last_touch' => $touch];
        }

        if (self::key($state['last_touch']) !== self::key($touch)) {
            $state['last_touch'] = $touch;

            return $state;
        }

        // Same campaign again: keep the original touch, add any click IDs it didn't have.
        foreach (self::CLICK_IDS as $id) {
            if (($touch[$id] ?? null) !== null) {
                $state['last_touch'][$id] = $touch[$id];
            }
        }

        return $state;
    }

    /**
     * Merge touches from a gv_at hand-off token: an earlier first touch wins, the last
     * touch follows the normal rules.
     */
    public static function mergeHandOff(?array $state, ?array $firstTouch, ?array $lastTouch): ?array
    {
        if ($firstTouch !== null) {
            if ($state === null) {
                $state = ['v' => 1, 'first_touch' => $firstTouch, 'last_touch' => $firstTouch];
            } elseif (strcmp($firstTouch['captured_at'], $state['first_touch']['captured_at']) < 0) {
                $state['first_touch'] = $firstTouch;
            }
        }

        // An older last touch never replaces a newer one.
        if ($lastTouch === null || ($state !== null && strcmp($lastTouch['captured_at'], $state['last_touch']['captured_at']) < 0)) {
            return $state;
        }

        return self::merge($state, $lastTouch);
    }

    /** source / medium / campaign: what makes a touch "different". */
    public static function key(array $touch): string
    {
        return implode("\x1f", [$touch['source'] ?? '', $touch['medium'] ?? '', $touch['campaign'] ?? '']);
    }

    /** @return array<string, string> the touch's non-empty click IDs */
    public static function clickIds(array $touch): array
    {
        return array_filter(array_intersect_key($touch, array_flip(self::CLICK_IDS)), fn ($v) => $v !== null);
    }

    public static function withoutClickIds(array $touch): array
    {
        return array_merge($touch, array_fill_keys(self::CLICK_IDS, null));
    }

    public static function stateWithoutClickIds(array $state): array
    {
        $state['first_touch'] = self::withoutClickIds($state['first_touch']);
        $state['last_touch'] = self::withoutClickIds($state['last_touch']);

        return $state;
    }

    public static function decode(mixed $raw): ?array
    {
        if (! is_string($raw) || $raw === '' || strlen($raw) > 8192) {
            return null;
        }

        $data = json_decode($raw, true);
        if (! is_array($data) || ($data['v'] ?? null) !== 1) {
            return null;
        }

        $first = self::sanitizeTouch($data['first_touch'] ?? null);
        $last = self::sanitizeTouch($data['last_touch'] ?? null);
        if ($first === null || $last === null) {
            return null;
        }

        return ['v' => 1, 'first_touch' => $first, 'last_touch' => $last];
    }

    public static function encode(array $state): string
    {
        $json = self::json($state);

        // Too big for a cookie (long click IDs): the first touch's click IDs go first.
        if (strlen(rawurlencode($json)) > self::COOKIE_MAX_BYTES) {
            $state['first_touch'] = self::withoutClickIds($state['first_touch']);
            $json = self::json($state);
        }
        if (strlen(rawurlencode($json)) > self::COOKIE_MAX_BYTES) {
            $json = self::json(self::stateWithoutClickIds($state));
        }

        return $json;
    }

    /**
     * Re-validate a touch that came from a cookie or a token. Returns null if it isn't one.
     */
    public static function sanitizeTouch(mixed $touch): ?array
    {
        if (! is_array($touch)) {
            return null;
        }

        $clean = [];
        foreach (self::UTM_FIELDS as $field) {
            $clean[$field] = self::cleanUtm($touch[$field] ?? null);
        }
        foreach (self::CLICK_IDS as $id) {
            $clean[$id] = self::cleanClickId($touch[$id] ?? null);
        }
        $clean['landing_page'] = is_string($touch['landing_page'] ?? null) ? self::cleanPath($touch['landing_page']) : null;
        $clean['referrer'] = is_string($touch['referrer'] ?? null) ? self::origin($touch['referrer']) : null;
        $clean['captured_at'] = self::cleanTimestamp($touch['captured_at'] ?? null);

        if ($clean['source'] === null || $clean['captured_at'] === null) {
            return null;
        }

        return $clean;
    }

    private static function cleanUtm(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = mb_strtolower(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', '', $value)));
        if ($value === '' || ! mb_check_encoding($value, 'UTF-8')) {
            return null;
        }

        // Never store personal data: an email, or a phone-like run of 10+ digits.
        if (str_contains($value, '@') || preg_match('/\d(?:[\s\-.()\/]?\d){9,}/', $value)) {
            return null;
        }

        return mb_substr($value, 0, self::UTM_MAX);
    }

    private static function cleanClickId(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[A-Za-z0-9_\-.~]{1,' . self::CLICK_ID_MAX . '}$/', $value) ? $value : null;
    }

    private static function cleanPath(string $path): string
    {
        $path = strtok($path, '?#') ?: '/';

        return mb_substr('/' . ltrim($path, '/'), 0, self::PATH_MAX);
    }

    private static function cleanTimestamp(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $value)) {
            return null;
        }

        return DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s\Z', $value, new DateTimeZone('UTC')) ? $value : null;
    }

    private static function timestamp(?DateTimeInterface $now): string
    {
        $now = $now ? DateTimeImmutable::createFromInterface($now) : new DateTimeImmutable();

        return $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }

    private static function hostOf(?string $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        return strtolower(rtrim($parts['host'], '.'));
    }

    private static function origin(string $url): ?string
    {
        $host = self::hostOf($url);
        if ($host === null) {
            return null;
        }

        $parts = parse_url($url);
        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';

        return strtolower($parts['scheme']) . '://' . $host . $port;
    }

    private static function hostIs(string $host, string $domain): bool
    {
        return $host === $domain || str_ends_with($host, '.' . $domain);
    }

    private static function isIgnoredHost(string $host, array $internalHosts): bool
    {
        foreach ([...array_map('strtolower', array_filter($internalHosts)), ...self::IGNORED_REFERRER_DOMAINS] as $domain) {
            if (self::hostIs($host, $domain)) {
                return true;
            }
        }

        return false;
    }

    private static function referralSource(string $host): string
    {
        return (string) preg_replace('/^(?:www|m|l|lm)\./', '', $host);
    }

    private static function json(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
