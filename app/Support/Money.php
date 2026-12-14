<?php

namespace App\Support;

/**
 * Prices as shown to visitors. Arabic pages say "جنيه" after the number ("1,500 جنيه");
 * English keeps the ISO code first ("EGP 1,500"). Structured data (head.blade.php) keeps the ISO code.
 */
final class Money
{
    public static function label(?string $currency): string
    {
        $code = strtoupper($currency ?: 'EGP');
        $key = "pricing.currency_labels.{$code}";

        return trans()->has($key) ? __($key) : $code;
    }

    public static function format(int|float|string|null $amount, ?string $currency): string
    {
        $number = number_format((float) $amount, 0);

        return self::labelAfter()
            ? $number.' '.self::label($currency)
            : self::label($currency).' '.$number;
    }

    public static function labelAfter(): bool
    {
        return app()->getLocale() === 'ar';
    }
}
