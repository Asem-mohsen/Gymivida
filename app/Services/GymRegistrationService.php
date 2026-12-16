<?php



namespace App\Services;

use App\Models\Product;
use App\Services\GymPlatform\GymRegistrationClient;
use App\Services\Marketing\AttributionPayload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use RuntimeException;

class GymRegistrationService
{
    private const SESSION_TOKEN_KEY = 'gym_registration.token';
    private const SESSION_IDEMPOTENCY_KEY = 'gym_registration.idempotency_key';

    public function __construct(
        protected GymRegistrationClient $client,
        protected ProductService $productService,
        protected DemoService $demo,
        protected AttributionPayload $attribution,
        protected HeardAboutOptions $heardAbout,
    ) {}

    public function resolvePlanFromQuery(?string $planSlug, ?string $billing): array
    {
        $billingCycle = in_array($billing, ['monthly', 'yearly'], true) ? $billing : 'monthly';
        $products = $this->productService->getActiveProductsWithFeatures();

        $selected = null;
        if (filled($planSlug)) {
            $needle = Str::lower(str_replace([' ', '_'], '-', $planSlug));
            $selected = $products->first(function (Product $product) use ($needle, $planSlug) {
                $en = Str::lower(str_replace([' ', '_'], '-', $product->getTranslation('name', 'en')));

                return $en === $needle || (string) $product->id === $planSlug;
            });
        }

        return [
            'products' => $products,
            'selected_plan_id' => $selected?->id,
            'billing_cycle' => $billingCycle,
        ];
    }

    public function ensureDraft(array $attributes = []): array
    {
        $token = Session::get(self::SESSION_TOKEN_KEY);
        if (is_string($token) && $token !== '') {
            $existing = $this->client->show($token);
            if ($existing['ok'] && ($existing['data']['can_edit'] ?? false)) {
                return $existing;
            }
        }

        $idempotencyKey = Session::get(self::SESSION_IDEMPOTENCY_KEY);
        if (! is_string($idempotencyKey) || $idempotencyKey === '') {
            $idempotencyKey = (string) Str::uuid();
            Session::put(self::SESSION_IDEMPOTENCY_KEY, $idempotencyKey);
        }

        $result = $this->client->start(array_filter([
            'idempotency_key' => $idempotencyKey,
            'locale' => $attributes['locale'] ?? app()->getLocale(),
            'external_plan_id' => isset($attributes['external_plan_id']) ? (string) $attributes['external_plan_id'] : null,
            'plan_name' => $attributes['plan_name'] ?? null,
            'billing_cycle' => $attributes['billing_cycle'] ?? 'monthly',
            'source' => 'marketing_site',
            // Visitors coming back from the interactive demo: source=demo + demo_ref.
            ...$this->demo->registrationAttribution(),
        ], fn ($value) => $value !== null && $value !== '') + $this->attribution->forApi());

        if (! $result['ok'] || empty($result['data']['reference'])) {
            throw new RuntimeException($result['message'] ?? 'Unable to start registration.');
        }

        Session::put(self::SESSION_TOKEN_KEY, $result['data']['reference']);

        return $result;
    }

    public function resume(string $token): array
    {
        $result = $this->client->show($token);

        if (! $result['ok']) {
            throw new RuntimeException($result['message'] ?? 'Registration not found.');
        }

        Session::put(self::SESSION_TOKEN_KEY, $token);

        return $result;
    }

    public function currentToken(): ?string
    {
        $token = Session::get(self::SESSION_TOKEN_KEY);

        return is_string($token) && $token !== '' ? $token : null;
    }

    public function saveDraft(array $payload): array
    {
        return $this->client->saveDraft($this->requireToken(), $this->withHeardAbout($payload) + $this->attribution->forApi());
    }

    public function submitStep(array $payload): array
    {
        return $this->client->submitStep($this->requireToken(), $this->withHeardAbout($payload) + $this->attribution->forApi());
    }

    /**
     * heard_about is optional; heard_about_other goes only with an option that has details
     * ("other"), so switching from "Other" to "Instagram" doesn't send the old text.
     */
    protected function withHeardAbout(array $payload): array
    {
        $choice = $payload['heard_about'] ?? null;
        if (! is_string($choice) || $choice === '') {
            unset($payload['heard_about']);
        }

        $other = is_string($payload['heard_about_other'] ?? null) ? trim($payload['heard_about_other']) : '';
        if ($other === '' || ! is_string($choice) || ! $this->heardAbout->hasDetails($choice)) {
            unset($payload['heard_about_other']);
        } else {
            $payload['heard_about_other'] = $other;
        }

        return $payload;
    }

    public function uploadMedia(UploadedFile $file, string $type): array
    {
        return $this->client->uploadMedia($this->requireToken(), $file, $type);
    }

    public function submit(array $payload = []): array
    {
        $token = $this->requireToken();

        // "How did you hear about Gymivida?" is asked on the last step. The platform's /submit
        // takes only the step-3 fields, so the answer is saved on the draft first (save-draft
        // already accepts it). A failed save must not block the registration itself.
        $heardAbout = array_intersect_key(
            $this->withHeardAbout($payload),
            array_flip(['heard_about', 'heard_about_other'])
        );
        unset($payload['heard_about'], $payload['heard_about_other']);
        if ($heardAbout !== []) {
            try {
                $this->client->saveDraft($token, $heardAbout + ['current_step' => 3]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // attribution + consent on /submit too, once gymivida.com confirms /submit accepts
        // them (ATTRIBUTION_ON_SUBMIT, off by default). The draft calls always carry them.
        if (config('services.marketing.attribution_on_submit')) {
            $payload += $this->attribution->forApi();
        }

        $result = $this->client->submit($token, $payload);

        if ($result['ok']) {
            Session::forget([self::SESSION_TOKEN_KEY, self::SESSION_IDEMPOTENCY_KEY]);
            $this->demo->forgetDemoRef();
        }

        return $result;
    }

    public function showCurrent(): ?array
    {
        $token = $this->currentToken();
        if (! $token) {
            return null;
        }

        $result = $this->client->show($token);

        return $result['ok'] ? $result : null;
    }

    protected function requireToken(): string
    {
        $token = $this->currentToken();
        if (! $token) {
            throw new RuntimeException('No active registration draft.');
        }

        return $token;
    }
}
