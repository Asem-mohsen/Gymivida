<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\RegistrationErrorLocalizer;
use App\Services\SocialRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SocialRegistrationController extends Controller
{
    public function __construct(
        protected SocialRegistrationService $socialRegistration,
        protected RegistrationErrorLocalizer $errorLocalizer,
    ) {}

    /** POST from the register form: send the browser to the platform's OAuth start URL. */
    public function redirect(Request $request, string $provider): RedirectResponse
    {
        abort_unless($this->socialRegistration->supports($provider), 404);

        $locale = in_array($request->input('locale'), ['en', 'ar'], true)
            ? (string) $request->input('locale')
            : app()->getLocale();

        app()->setLocale($locale);

        try {
            $url = $this->socialRegistration->begin($provider, $locale, [
                'external_plan_id' => $request->input('external_plan_id') ?: null,
                'plan_name' => $request->input('plan_name') ?: null,
                'billing_cycle' => in_array($request->input('billing_cycle'), ['monthly', 'yearly'], true)
                    ? $request->input('billing_cycle')
                    : 'monthly',
            ]);
        } catch (RuntimeException $e) {
            Log::warning('Social registration start failed', ['provider' => $provider, 'message' => $e->getMessage()]);

            return $this->backToForm($locale, 'error', $this->errorMessage('failed', $provider));
        }

        return redirect()->away($url);
    }

    /** GET: the platform redirects here with ?code=…&state=… or ?error=…&state=… */
    public function callback(Request $request): RedirectResponse
    {
        abort_unless($this->socialRegistration->enabled(), 404);

        $outcome = $this->socialRegistration->complete($request->query());

        // This route has no locale prefix; answer in the language the user started in.
        app()->setLocale($outcome['locale']);

        if ($outcome['error'] !== null) {
            return $this->backToForm($outcome['locale'], 'error', $this->errorMessage($outcome['error'], $outcome['provider']));
        }

        return $this->backToForm($outcome['locale'], 'success', __('registration.social_success', [
            'provider' => $this->providerLabel($outcome['provider']),
        ]));
    }

    /** JSON from the form's "Use email and password instead" button. */
    public function unlink(): JsonResponse
    {
        try {
            $result = $this->socialRegistration->unlink();
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => __('registration.social_unlink_failed')], 502);
        }

        if (! $result['ok']) {
            $localized = $this->errorLocalizer->localize($result['message'] ?? null, []);

            return response()->json(['success' => false, 'message' => $localized['message']], 422);
        }

        return response()->json(['success' => true, 'data' => $result['data']]);
    }

    protected function backToForm(string $locale, string $type, string $message): RedirectResponse
    {
        return redirect()
            ->route('registration.show', ['locale' => $locale])
            ->with('social_'.$type, $message);
    }

    protected function errorMessage(string $error, ?string $provider): string
    {
        $key = in_array($error, ['cancelled', 'account_exists', 'email_required', 'expired'], true)
            ? $error
            : 'failed';

        return __('registration.social_error_'.$key, ['provider' => $this->providerLabel($provider)]);
    }

    protected function providerLabel(?string $provider): string
    {
        return match ($provider) {
            'google' => 'Google',
            'facebook' => 'Facebook',
            default => __('registration.social_provider_generic'),
        };
    }
}
