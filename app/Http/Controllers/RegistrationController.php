<?php

namespace App\Http\Controllers;

use App\Services\DemoService;
use App\Services\GymRegistrationService;
use App\Services\HeardAboutOptions;
use App\Services\SocialRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class RegistrationController extends Controller
{
    public function __construct(
        protected GymRegistrationService $registrationService,
        protected SocialRegistrationService $socialRegistration,
        protected DemoService $demo,
        protected HeardAboutOptions $heardAbout,
    ) {}

    public function show(Request $request, string $locale): View
    {
        $planContext = $this->registrationService->resolvePlanFromQuery(
            $request->query('plan'),
            $request->query('billing')
        );

        $registration = null;
        $error = null;

        try {
            if ($request->filled('token')) {
                $result = $this->registrationService->resume((string) $request->query('token'));
                $registration = $result['data'] ?? null;
            } else {
                $current = $this->registrationService->showCurrent();
                $registration = $current['data'] ?? null;
            }
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }

        // Back from the interactive demo ("Start Your Free 60-Day Trial"):
        // /{locale}/register?source=demo&demo_ref=<uuid>&trial=60
        $demoRef = $request->query('demo_ref');
        $fromDemo = is_string($demoRef) && Str::isUuid($demoRef);
        $demoPrefilled = false;
        if ($fromDemo) {
            $this->demo->rememberDemoRef($demoRef);
            $prefill = $this->demo->prefill($demoRef);
            if ($prefill !== null) {
                $registration = $this->applyDemoPrefill($registration ?? [], $prefill);
                $demoPrefilled = true;
            }
        }

        $products = $planContext['products']->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->getTranslation('name', app()->getLocale()),
                'name_en' => $product->getTranslation('name', 'en'),
                'slug' => str($product->getTranslation('name', 'en'))->lower()->replace(' ', '-')->toString(),
                'monthly_price' => (float) $product->monthly_price,
                'yearly_price' => (float) $product->yearly_price,
                'currency' => $product->currency ?? 'EGP',
                'trial_period_days' => (int) $product->trial_period_days,
            ];
        })->values();

        return view('registration.form', [
            'products' => $products,
            'selectedPlanId' => $registration['external_plan_id'] ?? $planContext['selected_plan_id'],
            'billingCycle' => $registration['billing_cycle'] ?? $planContext['billing_cycle'],
            'registration' => $registration,
            'bootstrapError' => $error,
            'locale' => $locale,
            'socialProviders' => $this->socialRegistration->providers(),
            'fromDemo' => $fromDemo,
            'demoPrefilled' => $demoPrefilled,
            // null = platform unreachable: the optional question is not shown.
            'heardAbout' => $this->heardAbout->get(),
        ]);
    }

    /**
     * Fill only empty fields, so anything already in the visitor's draft wins. Every field
     * stays editable.
     *
     * @param  array<string, mixed>  $registration
     * @param  array<string, ?string>  $prefill
     * @return array<string, mixed>
     */
    protected function applyDemoPrefill(array $registration, array $prefill): array
    {
        $blank = fn ($value) => ! is_string($value) || trim($value) === '';

        if ($prefill['owner_name'] && $blank($registration['owner_name'] ?? null)) {
            $registration['owner_name'] = $prefill['owner_name'];
        }

        // One name was typed in the demo: Arabic script goes to the Arabic field, anything
        // else to the (required) English field.
        if ($prefill['gym_name']) {
            $field = preg_match('/\p{Arabic}/u', $prefill['gym_name']) ? 'ar' : 'en';
            $names = is_array($registration['gym_name'] ?? null) ? $registration['gym_name'] : [];
            if ($blank($names[$field] ?? null)) {
                $names[$field] = $prefill['gym_name'];
                $registration['gym_name'] = $names;
            }
        }

        // ISO code -> the form's free-text country; OTHER leaves it empty.
        if ($prefill['country'] && $blank($registration['country'] ?? null)) {
            $registration['country'] = $this->demo->registrationCountry($prefill['country']);
        }

        if ($prefill['business_type'] === 'ladies_gym' && $blank($registration['gym_type'] ?? null)) {
            $registration['gym_type'] = 'ladies_only';
        }

        return $registration;
    }

    public function success(string $locale): View
    {
        return view('registration.success', [
            'locale' => $locale,
        ]);
    }
}
