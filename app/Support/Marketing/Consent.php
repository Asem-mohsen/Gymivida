<?php

declare(strict_types=1);

namespace App\Support\Marketing;

/**
 * The visitor's cookie-banner choice, from the gv_consent cookie written by
 * public/assets/js/cookie-consent.js: {"v":1,"analytics":bool,"marketing":bool,"ts":<ms>}.
 *
 * The banner before December 2026 stored "granted" / "denied" (analytics only). Those
 * visitors see the banner again; until they answer, "granted" counts as analytics on,
 * marketing off, and they have not answered the new question ($answered = false).
 */
final class Consent
{
    public const COOKIE = 'gv_consent';

    public function __construct(
        public readonly bool $analytics,
        public readonly bool $marketing,
        public readonly bool $answered,
    ) {}

    public static function none(): self
    {
        return new self(false, false, false);
    }

    public static function fromCookie(mixed $raw): self
    {
        if (! is_string($raw) || $raw === '') {
            return self::none();
        }

        if ($raw === 'granted') {
            return new self(true, false, false);
        }

        if ($raw === 'denied') {
            return self::none();
        }

        $data = json_decode($raw, true);
        if (! is_array($data) || ($data['v'] ?? null) !== 1
            || ! is_bool($data['analytics'] ?? null) || ! is_bool($data['marketing'] ?? null)) {
            return self::none();
        }

        // Marketing without analytics isn't a choice the banner offers.
        return new self($data['analytics'], $data['analytics'] && $data['marketing'], true);
    }

    /** The visitor answered the current banner and did not choose marketing. */
    public function refusedMarketing(): bool
    {
        return $this->answered && ! $this->marketing;
    }

    /** @return array{analytics: bool, ads: bool} the API's "consent" object */
    public function toApi(): array
    {
        return ['analytics' => $this->analytics, 'ads' => $this->marketing];
    }
}
