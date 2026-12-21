<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Homepage product screenshots in public/assets/img/home: {name}.webp plus -tablet (864w) and
 * -mobile (600w). Arabic pages use the {name}-ar set once it exists, the English set until then.
 */
final class HomeImage
{
    /** Rendered width of the image column at each Bootstrap breakpoint. */
    public const SIZES = '(min-width: 1400px) 636px, (min-width: 1200px) 546px, (min-width: 992px) 456px, (min-width: 768px) 696px, (min-width: 576px) 516px, calc(100vw - 24px)';

    /**
     * The home hero's square screenshot, shown whole (object-fit: contain) in a full-width frame
     * (max 1152px inside 24px padding): 16:9 from 768px, so the image is 9/16 of the frame
     * width; square below that, so it fills the frame. Keep in step with assets/css/home.css.
     */
    public const HERO_SIZES = '(min-width: 1200px) 648px, (min-width: 768px) calc((100vw - 48px) * 0.5625), calc(100vw - 48px)';

    private const DIR = 'assets/img/home/';

    public static function src(string $name, ?string $locale = null): string
    {
        return asset(self::base($name, $locale) . '.webp');
    }

    /** @param int $fullWidth pixel width of the desktop file */
    public static function srcset(string $name, int $fullWidth, ?string $locale = null): string
    {
        $base = self::base($name, $locale);

        return asset($base . '-mobile.webp') . ' 600w, '
            . asset($base . '-tablet.webp') . ' 864w, '
            . asset($base . '.webp') . ' ' . $fullWidth . 'w';
    }

    private static function base(string $name, ?string $locale): string
    {
        $locale ??= app()->getLocale();
        $arabic = self::DIR . $name . '-ar';

        if ($locale === 'ar' && is_file(public_path($arabic . '.webp'))) {
            return $arabic;
        }

        return self::DIR . $name;
    }
}
