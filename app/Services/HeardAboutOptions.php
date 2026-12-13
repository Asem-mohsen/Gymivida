<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\GymPlatform\GymRegistrationClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * "How did you hear about Gymivida?" on registration step 1. The options come from
 * GET /api/v1/gym-registrations/options (data.heard_about); nothing is hard-coded here.
 * The question is optional: if the platform can't be reached, the field is simply not shown.
 */
class HeardAboutOptions
{
    private const CACHE_KEY = 'gym_registration.heard_about_options';
    private const FAILURE_CACHE_SECONDS = 300;

    private ?array $loaded = null;
    private bool $isLoaded = false;

    public function __construct(protected GymRegistrationClient $client) {}

    /**
     * @return array{question: array<string, string>, options: list<array{value: string, label: array<string, string>, has_details: bool}>, other_label: array<string, string>, other_max_length: int}|null
     */
    public function get(): ?array
    {
        if ($this->isLoaded) {
            return $this->loaded;
        }

        $key = self::CACHE_KEY . ':' . md5($this->client->baseUrl());
        $cached = Cache::get($key);
        if (is_array($cached)) {
            $this->loaded = $cached['options'] ?? null;
        } else {
            $this->loaded = $this->fetch();
            Cache::put(
                $key,
                ['options' => $this->loaded],
                $this->loaded !== null ? (int) config('services.gym_platform.registration_options_cache_seconds', 3600) : self::FAILURE_CACHE_SECONDS,
            );
        }
        $this->isLoaded = true;

        return $this->loaded;
    }

    /** @return list<string> */
    public function values(): array
    {
        return array_column($this->get()['options'] ?? [], 'value');
    }

    public function hasDetails(?string $value): bool
    {
        foreach ($this->get()['options'] ?? [] as $option) {
            if ($option['value'] === $value) {
                return $option['has_details'];
            }
        }

        return false;
    }

    public function otherMaxLength(): int
    {
        return $this->get()['other_max_length'] ?? 120;
    }

    private function fetch(): ?array
    {
        try {
            $result = $this->client->registrationOptions();
        } catch (\Throwable $e) {
            Log::warning('Registration options request failed', ['error' => $e->getMessage()]);

            return null;
        }

        return $result['ok'] ? $this->normalize($result['data']['heard_about'] ?? null) : null;
    }

    private function normalize(mixed $data): ?array
    {
        if (! is_array($data) || ! is_array($data['options'] ?? null)) {
            return null;
        }

        $options = [];
        foreach ($data['options'] as $option) {
            $value = is_array($option) ? ($option['value'] ?? null) : null;
            if (! is_string($value) || ! preg_match('/^[a-z0-9_]{1,40}$/', $value)) {
                continue;
            }
            $options[] = [
                'value' => $value,
                'label' => $this->translations($option['label'] ?? null, $value),
                'has_details' => (bool) ($option['has_details'] ?? false),
            ];
        }

        if ($options === []) {
            return null;
        }

        $max = (int) ($data['other_max_length'] ?? 120);

        return [
            'question' => $this->translations($data['question'] ?? null, ''),
            'options' => $options,
            'other_label' => $this->translations($data['other_label'] ?? null, ''),
            'other_max_length' => $max > 0 && $max <= 500 ? $max : 120,
        ];
    }

    /** @return array{en: string, ar: string} */
    private function translations(mixed $value, string $fallback): array
    {
        if (is_string($value)) {
            return ['en' => $value, 'ar' => $value];
        }

        $en = is_array($value) && is_string($value['en'] ?? null) ? $value['en'] : $fallback;
        $ar = is_array($value) && is_string($value['ar'] ?? null) ? $value['ar'] : $en;

        return ['en' => $en, 'ar' => $ar];
    }
}
