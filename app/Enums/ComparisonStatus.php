<?php

namespace App\Enums;

/**
 * Support level shown in the /compare tables.
 *
 * Gymivida cells use Available / Partial / Planned / NotSupported.
 * Alternatives (spreadsheets, paper, other software) may also use Varies,
 * because a whole category of products can't be described with one answer.
 */
enum ComparisonStatus: string
{
    case Available = 'available';
    case Partial = 'partial';
    case Planned = 'planned';
    case NotSupported = 'not_supported';
    case Varies = 'varies';

    public function label(?string $locale = null): string
    {
        return __('compare.status.'.$this->value, [], $locale);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Available => 'bi-check-circle-fill',
            self::Partial => 'bi-circle-half',
            self::Planned => 'bi-clock-history',
            self::NotSupported => 'bi-x-circle',
            self::Varies => 'bi-question-circle',
        };
    }

    /** Options for the Filament selects. */
    public static function options(bool $includeVaries = true): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            if ($case === self::Varies && ! $includeVaries) {
                continue;
            }
            $options[$case->value] = __('compare.status.'.$case->value, [], 'en');
        }

        return $options;
    }
}
