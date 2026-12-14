<?php

declare(strict_types=1);

namespace App\Services\Marketing;

use App\Http\Middleware\CaptureAttribution;
use App\Support\Marketing\Attribution;
use App\Support\Marketing\Consent;
use Illuminate\Http\Request;

/**
 * The optional "attribution" and "consent" objects sent with the demo and registration
 * API calls. Consent is enforced here as well as in the cookie:
 * - ga_client_id / ga_session_id only with analytics consent,
 * - click IDs and fbp / fbc only with marketing consent.
 * gymivida.com re-validates everything and enforces consent again.
 */
class AttributionPayload
{
    private Request $request;

    /**
     * @return array{attribution?: array, consent: array{analytics: bool, ads: bool}}
     */
    public function forApi(): array
    {
        try {
            return $this->build();
        } catch (\Throwable $e) {
            // Never block a form because of attribution.
            report($e);

            return [];
        }
    }

    private function build(): array
    {
        $this->request = request();
        $consent = Consent::fromCookie($this->request->cookie(Consent::COOKIE));
        $payload = ['consent' => $consent->toApi()];

        $state = $this->request->attributes->has(CaptureAttribution::REQUEST_ATTRIBUTE)
            ? $this->request->attributes->get(CaptureAttribution::REQUEST_ATTRIBUTE)
            : Attribution::decode($this->request->cookie(Attribution::COOKIE));

        if (! is_array($state)) {
            return $payload;
        }

        if (! $consent->marketing) {
            $state = Attribution::stateWithoutClickIds($state);
        }

        $attribution = [
            'first_touch' => $state['first_touch'],
            'last_touch' => $state['last_touch'],
        ];

        if ($consent->analytics) {
            $attribution['ga_client_id'] = $this->gaClientId();
            $attribution['ga_session_id'] = $this->gaSessionId();
        }

        if ($consent->marketing) {
            $attribution['fbp'] = $this->match('_fbp', '/^fb\.\d\.\d{10,13}\.\d{1,20}$/');
            $attribution['fbc'] = $this->match('_fbc', '/^fb\.\d\.\d{10,13}\.[A-Za-z0-9_\-.~]{1,500}$/');
        }

        $payload['attribution'] = array_filter($attribution, fn ($v) => $v !== null);

        return $payload;
    }

    /** _ga = GA1.1.1234567890.1704362400 → 1234567890.1704362400 */
    private function gaClientId(): ?string
    {
        $value = $this->request->cookie('_ga');

        return is_string($value) && preg_match('/^GA\d\.\d+\.(\d{1,20}\.\d{1,20})$/', $value, $m) ? $m[1] : null;
    }

    /** _ga_<ID> = GS1.1.<session_id>.… or GS2.1.s<session_id>$o… */
    private function gaSessionId(): ?string
    {
        $id = (string) config('services.marketing.ga4_measurement_id');
        if (! preg_match('/^G-([A-Z0-9]+)$/', $id, $m)) {
            return null;
        }

        $value = $this->request->cookie('_ga_' . $m[1]);
        if (! is_string($value)) {
            return null;
        }

        if (preg_match('/^GS1\.\d+\.(\d{1,20})\./', $value, $s) || preg_match('/^GS2\.\d+\.s(\d{1,20})(?:\$|$)/', $value, $s)) {
            return $s[1];
        }

        return null;
    }

    private function match(string $cookie, string $pattern): ?string
    {
        $value = $this->request->cookie($cookie);

        return is_string($value) && preg_match($pattern, $value) ? $value : null;
    }
}
