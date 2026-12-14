<?php

declare(strict_types=1);

namespace App\Support\Marketing;

/**
 * Links from this site to gymivida.com go through /out/gymivida?to=<path>, which adds the
 * visitor's own signed touches (?gv_at=) at click time. Building the token in the page
 * would put one visitor's token into HTML that might be cached and shown to others.
 */
final class OutboundLink
{
    /** Base URL of gymivida.com (staging: the staging site). */
    public static function base(): string
    {
        return rtrim((string) config('app.gymivida_website'), '/');
    }

    /**
     * The /out/ URL for a gymivida.com URL or path. Anything that isn't on gymivida.com is
     * returned unchanged.
     */
    public static function url(string $urlOrPath): string
    {
        $path = self::pathOnGymivida($urlOrPath);

        return $path === null ? $urlOrPath : route('out.gymivida', ['to' => $path]);
    }

    /**
     * A safe path (with optional query / fragment) on gymivida.com, or null. Never a
     * scheme, host, protocol-relative "//" or backslash: no open redirect.
     */
    public static function safePath(mixed $to): ?string
    {
        if (! is_string($to) || $to === '' || strlen($to) > 1024) {
            return null;
        }

        if (! preg_match('#^/(?![/\\\\])[^\s\\\\\x00-\x1F\x7F]*$#', $to)) {
            return null;
        }

        return $to;
    }

    private static function pathOnGymivida(string $urlOrPath): ?string
    {
        if (str_starts_with($urlOrPath, '/')) {
            return self::safePath($urlOrPath);
        }

        $base = parse_url(self::base());
        $url = parse_url($urlOrPath);
        if (! is_array($base) || ! is_array($url) || empty($url['host'])
            || strcasecmp($url['host'], (string) ($base['host'] ?? '')) !== 0) {
            return null;
        }

        $path = ($url['path'] ?? '') === '' ? '/' : $url['path'];
        $path .= isset($url['query']) ? '?' . $url['query'] : '';
        $path .= isset($url['fragment']) ? '#' . $url['fragment'] : '';

        return self::safePath($path);
    }
}
