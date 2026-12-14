<?php

declare(strict_types=1);

namespace App\Support\Marketing;

use Carbon\CarbonImmutable;

/**
 * Which tags the page loads (layout/header/head.blade.php). All IDs come from the env.
 */
final class TagConfig
{
    private const GA4_ID = '/^G-[A-Z0-9]{4,20}$/';

    public static function ga4Id(): ?string
    {
        $id = (string) config('services.marketing.ga4_measurement_id');

        return preg_match(self::GA4_ID, $id) ? $id : null;
    }

    /**
     * The old GA4 property during the 30-day overlap, then null: after GA4_LEGACY_UNTIL
     * (a Y-m-d date, inclusive, in the app timezone) it is neither loaded nor sent events.
     * Empty = no end date yet (set it when production goes live).
     */
    public static function legacyGa4Id(?CarbonImmutable $today = null): ?string
    {
        $id = (string) config('services.marketing.ga4_legacy_measurement_id');
        if (! preg_match(self::GA4_ID, $id) || $id === self::ga4Id()) {
            return null;
        }

        $until = (string) config('services.marketing.ga4_legacy_until');
        if ($until !== '') {
            try {
                $last = CarbonImmutable::createFromFormat('!Y-m-d', $until, config('app.timezone'));
            } catch (\Throwable) {
                $last = false;
            }
            // A bad date ends the overlap rather than keeping the old tag forever.
            if (! $last || ($today ?? CarbonImmutable::now(config('app.timezone')))->startOfDay()->gt($last)) {
                return null;
            }
        }

        return $id;
    }

    public static function metaPixelId(): ?string
    {
        if (! config('services.marketing.meta_pixel_enabled')) {
            return null;
        }

        $id = (string) config('services.marketing.meta_pixel_id');

        return preg_match('/^\d{6,20}$/', $id) ? $id : null;
    }

    /** Hosts joined by the GA4 cross-domain linker: gymivida.com and this site. */
    public static function linkerDomains(): array
    {
        return array_values(array_unique(array_filter([
            parse_url((string) config('app.gymivida_website'), PHP_URL_HOST),
            parse_url((string) config('app.url'), PHP_URL_HOST),
        ])));
    }
}
