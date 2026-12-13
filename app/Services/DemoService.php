<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\GymPlatform\DemoSessionClient;
use App\Services\Marketing\AttributionPayload;
use App\Support\Marketing\AnalyticsEvents;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Interactive demo hand-off with the gym platform (all calls server to server).
 *
 * - options():  countries / business types for the form, cached for an hour.
 * - launch():   creates the demo and returns the one-time launch URL (never stored long-term).
 * - prefill():  data the visitor typed in the demo, used to prefill /register.
 * - remember/currentDemoRef(): keeps source=demo + demo_ref through the registration flow.
 */
class DemoService
{
    private const OPTIONS_CACHE_KEY = 'demo_sessions.options';
    private const SESSION_DEMO_REF = 'gym_registration.demo_ref';

    /** Form fields the platform may return 422 errors for. */
    public const FORM_FIELDS = ['gym_name', 'visitor_name', 'country'];

    /** Same person-name rule as registration step 1 on the platform. */
    public const NAME_PATTERN = "/^[\\p{L}\\p{M}\\s\\-'.]+$/u";

    public function __construct(
        protected DemoSessionClient $client,
        protected AttributionPayload $attribution,
    ) {}

    /**
     * @return array{countries: list<array{code: string, name: array<string,string>, currency: ?string}>, trial_days: int, session_hours: int}|null
     */
    public function options(): ?array
    {
        $key = self::OPTIONS_CACHE_KEY . ':' . md5($this->client->baseUrl());
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $result = $this->client->options();
        } catch (RuntimeException|ConnectionException $e) {
            Log::warning('Demo options unavailable', ['error' => $e->getMessage()]);

            return null;
        }

        $data = $result['ok'] ? $this->normalizeOptions($result['data']) : null;
        if ($data === null) {
            return null;
        }

        // Only successful responses are cached, so an outage doesn't stick for an hour.
        Cache::put($key, $data, (int) config('services.gym_platform.demo.options_cache_seconds', 3600));

        return $data;
    }

    /**
     * Create a demo session on the platform.
     *
     * @param  array{gym_name: string, visitor_name: string, country: string}  $input
     * @return array{ok: true, launch_url: string, analytics_events: list<array{name: string, event_id: string}>}|array{ok: false, error: string, fields?: list<string>}
     *         error: validation | rate_limited | unavailable | failed
     */
    public function launch(array $input, string $locale, string $visitorIp, ?string $source): array
    {
        $payload = array_filter([
            'gym_name' => $input['gym_name'],
            'visitor_name' => $input['visitor_name'],
            'country' => $input['country'],
            'locale' => $locale,
            'source' => $source,
            'visitor_ip' => $visitorIp,
        ], fn ($value) => $value !== null && $value !== '');
        // Optional: "attribution" (gv_attr touches + GA / Meta browser IDs) and "consent".
        $payload += $this->attribution->forApi();

        try {
            $result = $this->client->create($payload);
        } catch (RuntimeException|ConnectionException $e) {
            // Includes "not configured" (missing URL / API key).
            Log::error('Demo session request failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'error' => 'failed'];
        }

        $status = (int) $result['status'];

        if ($result['ok']) {
            $url = $result['data']['launch_url'] ?? null;
            if ($this->isPlatformUrl($url)) {
                return ['ok' => true, 'launch_url' => $url, 'analytics_events' => AnalyticsEvents::fromResponse($result)];
            }

            Log::error('Demo session response had no usable launch_url', ['status' => $status]);

            return ['ok' => false, 'error' => 'failed'];
        }

        if ($status === 422) {
            $errors = is_array($result['errors'] ?? null) ? $result['errors'] : [];
            $fields = array_values(array_intersect(self::FORM_FIELDS, array_keys($errors)));
            $other = array_diff(array_keys($errors), self::FORM_FIELDS);
            if ($other !== []) {
                // locale / source / visitor_ip are ours, not the visitor's: log them.
                Log::warning('Demo session rejected non-form fields', ['fields' => array_values($other)]);
            }

            return $fields !== []
                ? ['ok' => false, 'error' => 'validation', 'fields' => $fields]
                : ['ok' => false, 'error' => 'failed'];
        }

        if ($status === 429) {
            return ['ok' => false, 'error' => 'rate_limited'];
        }

        if ($status === 503) {
            return ['ok' => false, 'error' => 'unavailable'];
        }

        if (in_array($status, [401, 403], true)) {
            Log::error('Demo session API rejected the marketing API key or config', ['status' => $status]);
        }

        return ['ok' => false, 'error' => 'failed'];
    }

    /**
     * @return array{gym_name: ?string, owner_name: ?string, country: ?string, locale: ?string, business_type: ?string}|null
     */
    public function prefill(string $demoRef): ?array
    {
        if (! Str::isUuid($demoRef)) {
            return null;
        }

        try {
            $result = $this->client->prefill($demoRef);
        } catch (RuntimeException|ConnectionException $e) {
            Log::warning('Demo prefill unavailable', ['error' => $e->getMessage()]);

            return null;
        }

        if (! $result['ok'] || ! is_array($result['data'])) {
            return null;
        }

        $data = $result['data'];
        $string = fn (string $key) => is_string($data[$key] ?? null) && trim($data[$key]) !== '' ? trim($data[$key]) : null;

        return [
            'gym_name' => $string('gym_name'),
            'owner_name' => $string('owner_name'),
            'country' => $string('country'),
            'locale' => $string('locale'),
            'business_type' => $string('business_type'),
        ];
    }

    /**
     * Registration's country field is free text (e.g. "Egypt"): map the ISO code to the
     * country's English name. OTHER or an unknown code gives an empty field.
     */
    public function registrationCountry(?string $code): string
    {
        if ($code === null || strtoupper($code) === 'OTHER') {
            return '';
        }

        $country = collect($this->options()['countries'] ?? [])
            ->first(fn ($c) => strtoupper($c['code']) === strtoupper($code));

        return (string) ($country['name']['en'] ?? '');
    }

    public function rememberDemoRef(string $demoRef): void
    {
        if (Str::isUuid($demoRef)) {
            Session::put(self::SESSION_DEMO_REF, strtolower($demoRef));
        }
    }

    public function currentDemoRef(): ?string
    {
        $ref = Session::get(self::SESSION_DEMO_REF);

        return is_string($ref) && Str::isUuid($ref) ? $ref : null;
    }

    public function forgetDemoRef(): void
    {
        Session::forget(self::SESSION_DEMO_REF);
    }

    /** demo_ref is only sent to the registration API when both point at the same platform. */
    public function registrationAttribution(): array
    {
        $ref = $this->currentDemoRef();
        if (! $ref || ! $this->client->sharesPlatformWithRegistration()) {
            return [];
        }

        return ['source' => 'demo', 'demo_ref' => $ref];
    }

    /** Only redirect to an https URL on the demo platform's own host. */
    private function isPlatformUrl(mixed $url): bool
    {
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $target = parse_url($url);
        $platform = parse_url($this->client->baseUrl());

        return ($target['scheme'] ?? '') === 'https'
            && isset($target['host'], $platform['host'])
            && strcasecmp($target['host'], $platform['host']) === 0;
    }

    private function normalizeOptions(mixed $data): ?array
    {
        if (! is_array($data) || ! is_array($data['countries'] ?? null)) {
            return null;
        }

        $countries = collect($data['countries'])
            ->filter(fn ($c) => is_array($c) && is_string($c['code'] ?? null) && $c['code'] !== '')
            ->map(fn ($c) => [
                'code' => $c['code'],
                'name' => is_array($c['name'] ?? null) ? $c['name'] : ['en' => (string) ($c['name'] ?? $c['code'])],
                'currency' => is_string($c['currency'] ?? null) ? $c['currency'] : null,
            ])->values()->all();

        if ($countries === []) {
            return null;
        }

        return [
            'countries' => $countries,
            'trial_days' => (int) ($data['trial_days'] ?? 60),
            'session_hours' => (int) ($data['session_hours'] ?? 24),
        ];
    }
}
