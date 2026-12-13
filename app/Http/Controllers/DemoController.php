<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\DemoService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "Try Interactive Demo" entry page.
 *
 * The form posts here; we validate, ask the platform for a demo (server to server, with the
 * visitor's IP for its rate limit) and send the browser to the one-time launch URL. The URL
 * never reaches client-side code: the JS path only gets a link to demo.launch, which reads
 * the URL from the server session once and 302s to it.
 */
class DemoController extends Controller
{
    /** Launch URLs are valid for 5 minutes on the platform; drop ours a little earlier. */
    private const LAUNCH_TTL_SECONDS = 240;
    private const SESSION_LAUNCH = 'demo.pending_launch';

    public function __construct(protected DemoService $demo) {}

    public function show(Request $request, string $locale): View
    {
        $options = $this->demo->options();
        $source = $request->query('utm_campaign') ?: $request->query('source');

        return view('demo.show', [
            'locale' => $locale,
            'options' => $options,
            'countries' => collect($options['countries'] ?? [])->map(fn ($c) => [
                'code' => $c['code'],
                'name' => $c['name'][$locale] ?? $c['name']['en'] ?? $c['code'],
            ])->all(),
            'trialDays' => (int) ($options['trial_days'] ?? 60),
            'sessionHours' => (int) ($options['session_hours'] ?? 24),
            'source' => $this->cleanSource($source),
        ]);
    }

    public function store(Request $request, string $locale): JsonResponse|RedirectResponse
    {
        // Honeypot: real visitors never see or fill this field.
        if (filled($request->input('website'))) {
            return $this->failure($request, $locale, 'failed');
        }

        $options = $this->demo->options();
        if ($options === null) {
            return $this->failure($request, $locale, 'unavailable');
        }

        $validator = Validator::make($request->all(), [
            'gym_name' => ['required', 'string', 'min:2', 'max:80'],
            'visitor_name' => ['required', 'string', 'min:2', 'max:80', 'regex:' . DemoService::NAME_PATTERN],
            'country' => ['required', 'string', Rule::in(array_column($options['countries'], 'code'))],
        ]);

        if ($validator->fails()) {
            return $this->failure($request, $locale, 'validation', array_keys($validator->errors()->messages()));
        }

        $input = $validator->validated();
        $result = $this->demo->launch(
            $input,
            $locale,
            $this->visitorIp($request),
            $this->cleanSource($request->input('source')),
        );

        if (! $result['ok']) {
            return $this->failure($request, $locale, $result['error'], $result['fields'] ?? []);
        }

        if (! $request->expectsJson()) {
            return $this->launchRedirect($result['launch_url']);
        }

        // Encrypted and single use; read back by launch() within seconds.
        $request->session()->put(self::SESSION_LAUNCH, [
            'url' => Crypt::encryptString($result['launch_url']),
            'at' => now()->getTimestamp(),
        ]);

        return response()->json([
            'success' => true,
            'redirect' => route('demo.launch', ['locale' => $locale]),
            // event_id for the Meta Pixel "Lead" (de-duplication). GA4 gets demo_started
            // from gymivida.com's server, never from the browser.
            'analytics' => ['events' => $result['analytics_events'] ?? []],
        ])->header('Cache-Control', 'no-store');
    }

    public function launch(Request $request, string $locale): RedirectResponse
    {
        $pending = $request->session()->pull(self::SESSION_LAUNCH);

        $url = null;
        if (is_array($pending) && is_string($pending['url'] ?? null)
            && now()->getTimestamp() - (int) ($pending['at'] ?? 0) <= self::LAUNCH_TTL_SECONDS) {
            try {
                $url = Crypt::decryptString($pending['url']);
            } catch (DecryptException) {
                $url = null;
            }
        }

        if (! $url) {
            return redirect()
                ->route('demo.show', ['locale' => $locale])
                ->with('demo_error', 'expired');
        }

        return $this->launchRedirect($url);
    }

    private function launchRedirect(string $url): RedirectResponse
    {
        return redirect()->away($url)
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    /**
     * @param  list<string>  $fields
     */
    private function failure(Request $request, string $locale, string $error, array $fields = []): JsonResponse|RedirectResponse
    {
        $fieldErrors = [];
        foreach ($fields as $field) {
            $fieldErrors[$field] = __('interactive_demo.errors.' . $field);
        }

        $message = __('interactive_demo.errors.' . match ($error) {
            'validation' => 'check_fields',
            'rate_limited' => 'rate_limited',
            'unavailable' => 'unavailable',
            default => 'generic',
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'error' => $error,
                'message' => $message,
                'errors' => $fieldErrors,
            ], match ($error) {
                'validation' => 422,
                'rate_limited' => 429,
                'unavailable' => 503,
                default => 502,
            });
        }

        return redirect()
            ->route('demo.show', ['locale' => $locale])
            ->withErrors($fieldErrors)
            ->withInput($request->only(['gym_name', 'visitor_name', 'country', 'source']))
            ->with('demo_error', $error)
            ->with('demo_error_message', $message);
    }

    private function visitorIp(Request $request): string
    {
        $header = (string) config('services.gym_platform.demo.client_ip_header');
        if ($header !== '') {
            $value = trim(explode(',', (string) $request->header($header))[0]);
            if (filter_var($value, FILTER_VALIDATE_IP)) {
                return $value;
            }
        }

        return (string) $request->ip();
    }

    private function cleanSource(mixed $source): ?string
    {
        return is_string($source) && preg_match('/^[A-Za-z0-9_.\-]{1,64}$/', $source) ? $source : null;
    }
}
