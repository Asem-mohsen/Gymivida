<?php

namespace App\Enums;

enum FaqKind: string
{
    case Static = 'static';
    case FreeTrial = 'free_trial';
    case Pricing = 'pricing';

    /** Generated kinds build their answer from the live products, so they store no answer text. */
    public function isGenerated(): bool
    {
        return $this !== self::Static;
    }

    public function label(): string
    {
        return match ($this) {
            self::Static => 'Static',
            self::FreeTrial => 'Free trial',
            self::Pricing => 'Pricing',
        };
    }
}
