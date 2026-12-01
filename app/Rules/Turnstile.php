<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile: verifies the widget token server side (siteverify).
 * Tokens are single use and expire after 5 minutes.
 */
class Turnstile implements ValidationRule
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(private ?string $remoteIp = null) {}

    public static function enabled(): bool
    {
        return (bool) config('services.turnstile.enabled')
            && (string) config('services.turnstile.site_key') !== ''
            && (string) config('services.turnstile.secret_key') !== '';
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '' || strlen($value) > 2048) {
            $fail(__('contact.captcha_required'));

            return;
        }

        try {
            $response = Http::asForm()->timeout(8)->post(self::VERIFY_URL, array_filter([
                'secret' => (string) config('services.turnstile.secret_key'),
                'response' => $value,
                'remoteip' => $this->remoteIp,
            ]));
        } catch (ConnectionException $e) {
            // Cloudflare unreachable: don't lose real leads during an outage.
            Log::warning('Turnstile verification skipped: siteverify unreachable', ['error' => $e->getMessage()]);

            return;
        }

        if (! $response->successful() || $response->json('success') !== true) {
            Log::info('Turnstile verification failed', ['codes' => $response->json('error-codes')]);
            $fail(__('contact.captcha_failed'));
        }
    }
}
