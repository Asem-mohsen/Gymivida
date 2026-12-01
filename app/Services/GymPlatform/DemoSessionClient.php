<?php

declare(strict_types=1);

namespace App\Services\GymPlatform;

/**
 * Interactive demo endpoints on the gym platform. Same transport, API key header and
 * error parsing as registration; the base URL and key can be overridden for the demo only
 * (services.gym_platform.demo.url / api_key) so it can be tested against dev first.
 */
class DemoSessionClient extends GymRegistrationClient
{
    public function options(): array
    {
        return $this->parse($this->client()->get('/api/v1/demo-sessions/options'));
    }

    public function create(array $payload): array
    {
        return $this->parse($this->client()->post('/api/v1/demo-sessions', $payload));
    }

    public function prefill(string $demoRef): array
    {
        return $this->parse($this->client()->get('/api/v1/demo-sessions/' . rawurlencode($demoRef) . '/prefill'));
    }

    public function baseUrl(): string
    {
        $url = (string) config('services.gym_platform.demo.url');

        return $url !== '' ? rtrim($url, '/') : parent::baseUrl();
    }

    /** True when demos and registrations go to the same platform (demo_ref is only meaningful there). */
    public function sharesPlatformWithRegistration(): bool
    {
        return $this->baseUrl() === parent::baseUrl();
    }

    protected function apiKey(): string
    {
        $key = (string) config('services.gym_platform.demo.api_key');

        return $key !== '' ? $key : parent::apiKey();
    }
}
