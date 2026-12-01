<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\GymPlatform\GymRegistrationClient;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * "Continue with Google/Facebook" on the register form.
 *
 * This site never talks to Google or Facebook and holds no OAuth secrets. The gym platform
 * (gymivida.com) runs OAuth, then sends the browser back here with a single-use code, which
 * we redeem server-to-server. The platform attaches the verified identity to the draft.
 */
class SocialRegistrationService
{
    private const SESSION_KEY = 'gym_registration.social_oauth';
    private const PENDING_TTL_SECONDS = 600;

    /** Error codes the platform may send back; anything else is reported as "failed". */
    private const KNOWN_ERRORS = ['cancelled', 'account_exists', 'email_required', 'expired'];

    public function __construct(
        protected GymRegistrationClient $client,
        protected GymRegistrationService $registrationService,
    ) {}

    public function enabled(): bool
    {
        return (bool) config('services.gym_platform.social_registration.enabled', false);
    }

    /** @return list<string> */
    public function providers(): array
    {
        return $this->enabled()
            ? array_values((array) config('services.gym_platform.social_registration.providers', []))
            : [];
    }

    public function supports(string $provider): bool
    {
        return in_array($provider, $this->providers(), true);
    }

    /**
     * Ensure a draft exists, then return the platform URL that starts OAuth for it.
     *
     * @param  array<string, mixed>  $draftAttributes
     */
    public function begin(string $provider, string $locale, array $draftAttributes): string
    {
        $this->registrationService->ensureDraft($draftAttributes + ['locale' => $locale]);
        $token = $this->registrationService->currentToken();
        if (! $token) {
            throw new RuntimeException('No active registration draft.');
        }

        $state = Str::random(64);
        Session::put(self::SESSION_KEY, [
            'state' => $state,
            'provider' => $provider,
            'locale' => $locale,
            'token' => $token,
            'expires_at' => now()->addSeconds(self::PENDING_TTL_SECONDS)->getTimestamp(),
        ]);

        $result = $this->client->socialStart($token, [
            'provider' => $provider,
            'return_url' => route('registration.social.callback'),
            'state' => $state,
            'locale' => $locale,
        ]);

        $url = is_string($result['authorize_url'] ?? null) ? $result['authorize_url'] : '';

        if (! $result['ok'] || ! $this->isPlatformUrl($url)) {
            Session::forget(self::SESSION_KEY);
            throw new RuntimeException($result['message'] ?? 'Unable to start social sign-up.');
        }

        return $url;
    }

    /**
     * Handle the browser coming back from the platform.
     *
     * @param  array<string, mixed>  $query
     * @return array{locale: string, provider: ?string, error: ?string}
     */
    public function complete(array $query): array
    {
        // Pull: the pending state can be used once, whatever the outcome.
        $pending = Session::pull(self::SESSION_KEY);
        $fallbackLocale = (string) (Session::get('locale') ?: config('app.fallback_locale', 'en'));

        if (! is_array($pending) || ! isset($pending['state'], $pending['token'])) {
            return $this->outcome($fallbackLocale, null, 'expired');
        }

        $locale = (string) $pending['locale'];
        $provider = (string) $pending['provider'];
        $state = $query['state'] ?? null;

        if (! is_string($state) || ! hash_equals((string) $pending['state'], $state)) {
            return $this->outcome($locale, $provider, 'failed');
        }

        if ((int) $pending['expires_at'] < now()->getTimestamp()
            || $this->registrationService->currentToken() !== $pending['token']) {
            return $this->outcome($locale, $provider, 'expired');
        }

        if (isset($query['error'])) {
            $error = is_string($query['error']) && in_array($query['error'], self::KNOWN_ERRORS, true)
                ? $query['error']
                : 'failed';

            return $this->outcome($locale, $provider, $error);
        }

        $code = $query['code'] ?? null;
        if (! is_string($code) || ! preg_match('/^[A-Za-z0-9_-]{32,256}$/', $code)) {
            return $this->outcome($locale, $provider, 'failed');
        }

        try {
            $result = $this->client->socialExchange((string) $pending['token'], $code);
        } catch (RuntimeException) {
            return $this->outcome($locale, $provider, 'failed');
        }

        if (! $result['ok']) {
            $errorCode = $result['raw']['error_code'] ?? null;

            return $this->outcome(
                $locale,
                $provider,
                is_string($errorCode) && in_array($errorCode, self::KNOWN_ERRORS, true) ? $errorCode : 'failed'
            );
        }

        return $this->outcome($locale, $provider, null);
    }

    /** Detach the social identity so the owner can register with email and password instead. */
    public function unlink(): array
    {
        $token = $this->registrationService->currentToken();
        if (! $token) {
            throw new RuntimeException('No active registration draft.');
        }

        return $this->client->socialUnlink($token);
    }

    protected function isPlatformUrl(string $url): bool
    {
        $target = parse_url($url);
        $platform = parse_url((string) config('services.gym_platform.url'));

        return is_array($target) && is_array($platform)
            && ($target['scheme'] ?? '') === 'https'
            && isset($target['host'], $platform['host'])
            && strcasecmp($target['host'], $platform['host']) === 0
            && ! isset($target['user']) && ! isset($target['pass']);
    }

    /** @return array{locale: string, provider: ?string, error: ?string} */
    protected function outcome(string $locale, ?string $provider, ?string $error): array
    {
        return [
            'locale' => in_array($locale, ['en', 'ar'], true) ? $locale : 'en',
            'provider' => $provider,
            'error' => $error,
        ];
    }
}
