<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InteractiveDemoTest extends TestCase
{
    use DatabaseTransactions;

    private const DEMO_REF = '9f0c2b1e-4a7d-4c3e-9b2a-1d2e3f4a5b6c';
    private const LAUNCH_URL = 'https://gym-platform.test/demo/launch/' . 'abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789';

    protected function setUp(): void
    {
        parent::setUp();

        // Same setup as GymRegistrationFlowTest: pages read products from MySQL.
        config([
            'services.gym_platform.url' => 'https://gym-platform.test',
            'services.gym_platform.api_key' => 'test-key',
            'services.gym_platform.demo.url' => null,
            'services.gym_platform.demo.api_key' => null,
            'services.gym_platform.demo.client_ip_header' => null,
        ]);
        $this->useMarketingDatabase();
    }


    private function demoOptions(): array
    {
        return [
            'success' => true,
            'data' => [
                'countries' => [
                    ['code' => 'EG', 'name' => ['en' => 'Egypt', 'ar' => 'مصر'], 'currency' => 'EGP'],
                    ['code' => 'JO', 'name' => ['en' => 'Jordan', 'ar' => 'الأردن'], 'currency' => 'JOD'],
                    ['code' => 'OTHER', 'name' => ['en' => 'Other', 'ar' => 'أخرى'], 'currency' => 'USD'],
                ],
                'business_types' => [
                    ['value' => 'gym', 'label' => ['en' => 'Gym', 'ar' => 'نادٍ رياضي']],
                    ['value' => 'ladies_gym', 'label' => ['en' => 'Ladies gym', 'ar' => 'نادٍ للسيدات']],
                ],
                'trial_days' => 60,
                'session_hours' => 24,
            ],
        ];
    }

    private function fakePlatform(?array $create = null, int $createStatus = 201): void
    {
        Http::fake([
            'gym-platform.test/api/v1/demo-sessions/options' => Http::response($this->demoOptions()),
            'gym-platform.test/api/v1/demo-sessions' => Http::response($create ?? [
                'success' => true,
                'data' => [
                    'demo_ref' => self::DEMO_REF,
                    'launch_url' => self::LAUNCH_URL,
                    'launch_url_expires_at' => now()->addMinutes(5)->toIso8601String(),
                    'expires_at' => now()->addDay()->toIso8601String(),
                    'currency' => 'JOD',
                ],
            ], $createStatus),
        ]);
    }

    private function validInput(array $overrides = []): array
    {
        return array_merge([
            'gym_name' => 'Iron Temple Fitness',
            'visitor_name' => 'Rania Haddad',
            'country' => 'JO',
            'source' => 'homepage_hero',
        ], $overrides);
    }

    // ---- Visibility (always on, for every visitor) ----

    public function test_every_visitor_sees_ctas_on_home_and_register_but_not_in_nav(): void
    {
        $this->fakePlatform();

        $en = $this->get('/en')->assertOk();
        foreach (['hero', 'product', 'book'] as $placement) {
            $en->assertSee('data-demo-placement="' . $placement . '"', false);
        }
        $en->assertDontSee('data-demo-placement="nav"', false);
        $en->assertSee('/en/demo?source=homepage_hero', false);
        $en->assertSee('/en/demo?source=homepage_product', false);

        $this->get('/ar')->assertOk()
            ->assertSee(__('homepage.hero.cta_demo', [], 'ar'))
            ->assertSee('/ar/demo?source=homepage_hero', false)
            ->assertSee('/ar/demo?source=homepage_book', false);

        $this->get('/en/register')->assertOk()
            ->assertSee('data-demo-placement="register"', false)
            ->assertSee('/en/demo?source=register_page', false);
    }


    // ---- Entry page ----

    public function test_demo_page_renders_form_in_english_without_contact_fields(): void
    {
        $this->fakePlatform();

        $this->get('/en/demo?utm_campaign=spring_launch')->assertOk()
            ->assertSee('See Gymivida run your gym, in 2 minutes')
            ->assertSee('Launch my demo')
            ->assertSee('name="gym_name"', false)
            ->assertSee('name="visitor_name"', false)
            ->assertSee('<option value="JO"', false)
            ->assertSee('value="spring_launch"', false)
            ->assertSee('<title>Try the Gymivida Demo', false)
            ->assertSee('index, follow', false)
            ->assertDontSee('noindex', false)
            ->assertDontSee('name="business_type"', false)
            ->assertDontSee('name="email"', false)
            ->assertDontSee('name="password"', false)
            ->assertDontSee('test-key');
    }

    public function test_demo_page_renders_rtl_arabic_with_localized_countries(): void
    {
        $this->fakePlatform();

        $this->get('/ar/demo')->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('شوف جيميفيدا بيدير الجيم بتاعك في دقيقتين')
            ->assertSee('شغّل العرض التجريبي')
            ->assertSee('الأردن');
    }

    public function test_options_are_cached(): void
    {
        $this->fakePlatform();

        $this->get('/en/demo')->assertOk();
        $this->get('/ar/demo')->assertOk();

        Http::assertSentCount(1);
    }

    public function test_options_outage_shows_unavailable_notice(): void
    {
        Http::fake(['gym-platform.test/*' => Http::response(['success' => false], 503)]);

        $this->get('/en/demo')->assertOk()
            ->assertSee('The demo is taking a short break')
            ->assertDontSee('id="demo-form"', false);
    }

    // ---- Form handler ----

    public function test_success_redirects_to_launch_url_and_sends_visitor_ip_server_to_server(): void
    {
        $this->fakePlatform();

        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->post('/en/demo', $this->validInput());

        $response->assertRedirect(self::LAUNCH_URL);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('test-key', (string) $response->getContent());

        Http::assertSent(function (ClientRequest $request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://gym-platform.test/api/v1/demo-sessions'
                && $request->hasHeader('X-Api-Key', 'test-key')
                && $request['gym_name'] === 'Iron Temple Fitness'
                && $request['visitor_name'] === 'Rania Haddad'
                && $request['country'] === 'JO'
                && ! isset($request['business_type'])
                && $request['locale'] === 'en'
                && $request['source'] === 'homepage_hero'
                && $request['visitor_ip'] === '203.0.113.7';
        });
    }

    public function test_configured_proxy_header_supplies_the_visitor_ip(): void
    {
        $this->fakePlatform();
        config(['services.gym_platform.demo.client_ip_header' => 'CF-Connecting-IP']);

        $this->withHeader('CF-Connecting-IP', '198.51.100.23')
            ->post('/en/demo', $this->validInput())
            ->assertRedirect(self::LAUNCH_URL);

        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/demo-sessions') && $r['visitor_ip'] === '198.51.100.23');
    }

    public function test_json_submit_never_returns_the_launch_url_and_the_launch_link_works_once(): void
    {
        $this->fakePlatform();

        $response = $this->postJson('/ar/demo', $this->validInput());
        $response->assertOk()->assertJson(['success' => true, 'redirect' => url('/ar/demo/launch')]);
        $this->assertStringNotContainsString('demo/launch/', (string) $response->getContent());
        $this->assertStringNotContainsString('abcdef0123', (string) $response->getContent());

        $this->get('/ar/demo/launch')->assertRedirect(self::LAUNCH_URL);
        // Single use: a second visit goes back to the form.
        $this->get('/ar/demo/launch')->assertRedirect('/ar/demo')->assertSessionHas('demo_error', 'expired');
    }

    public function test_platform_422_maps_to_inline_errors_in_the_page_language(): void
    {
        $this->fakePlatform([
            'success' => false,
            'message' => 'The given data was invalid.',
            'errors' => ['visitor_name' => ['The visitor name format is invalid.']],
        ], 422);

        $this->postJson('/ar/demo', $this->validInput())
            ->assertStatus(422)
            ->assertJsonPath('error', 'validation')
            ->assertJsonPath('errors.visitor_name', 'أدخل اسمك بالأحرف فقط (من 2 إلى 80 حرفًا).');

        // Without JS: back to the form with the field error and the input kept.
        $this->post('/en/demo', $this->validInput())
            ->assertRedirect('/en/demo')
            ->assertSessionHasErrors(['visitor_name' => 'Enter your name using letters only (2 to 80 characters).'])
            ->assertSessionHasInput('gym_name', 'Iron Temple Fitness');
    }

    public function test_local_validation_rejects_bad_input_without_calling_create(): void
    {
        $this->fakePlatform();

        $this->postJson('/en/demo', $this->validInput(['visitor_name' => 'R2-D2', 'gym_name' => 'X', 'country' => 'ZZ']))
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['gym_name', 'visitor_name', 'country']]);

        Http::assertNotSent(fn (ClientRequest $r) => $r->method() === 'POST');
    }

    public function test_429_shows_the_wait_message(): void
    {
        $this->fakePlatform(['success' => false, 'message' => 'Too Many Attempts.'], 429);

        $this->postJson('/en/demo', $this->validInput())
            ->assertStatus(429)
            ->assertJsonPath('error', 'rate_limited')
            ->assertJsonPath('message', 'Please wait a few minutes before starting another demo.');
    }

    public function test_503_shows_the_unavailable_message(): void
    {
        $this->fakePlatform(['success' => false, 'message' => 'Demo disabled.'], 503);

        $this->post('/en/demo', $this->validInput())
            ->assertRedirect('/en/demo')
            ->assertSessionHas('demo_error', 'unavailable');

        $this->followingRedirects()->post('/en/demo', $this->validInput())
            ->assertSee('The demo is temporarily unavailable.');
    }

    public function test_401_is_logged_and_shows_a_generic_error(): void
    {
        $this->fakePlatform(['success' => false, 'message' => 'Invalid API key.'], 401);

        $this->postJson('/en/demo', $this->validInput())
            ->assertStatus(502)
            ->assertJsonPath('error', 'failed')
            ->assertJsonPath('message', 'We couldn\'t start your demo. Please try again.');
    }

    public function test_missing_api_key_shows_a_generic_error(): void
    {
        $this->fakePlatform();
        $this->get('/en/demo')->assertOk(); // options cached while the key was set

        config(['services.gym_platform.api_key' => null]);

        $this->postJson('/en/demo', $this->validInput())
            ->assertStatus(502)
            ->assertJsonPath('error', 'failed');

        Http::assertNotSent(fn (ClientRequest $r) => $r->method() === 'POST');
    }

    public function test_launch_url_on_another_host_is_refused(): void
    {
        $this->fakePlatform(['success' => true, 'data' => ['launch_url' => 'https://evil.example/demo/launch/x']]);

        $this->post('/en/demo', $this->validInput())
            ->assertRedirect('/en/demo')
            ->assertSessionHas('demo_error', 'failed');
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->fakePlatform();

        $this->post('/en/demo', $this->validInput(['website' => 'http://spam.example']))
            ->assertRedirect('/en/demo');

        Http::assertNotSent(fn (ClientRequest $r) => $r->method() === 'POST');
    }

    public function test_demo_platform_override_uses_its_own_url_and_key(): void
    {
        config([
            'services.gym_platform.demo.url' => 'https://dev-platform.test',
            'services.gym_platform.demo.api_key' => 'dev-key',
        ]);
        Http::fake([
            'dev-platform.test/api/v1/demo-sessions/options' => Http::response($this->demoOptions()),
            'dev-platform.test/api/v1/demo-sessions' => Http::response(['success' => true, 'data' => [
                'demo_ref' => self::DEMO_REF,
                'launch_url' => 'https://dev-platform.test/demo/launch/abc',
            ]], 201),
        ]);

        $this->post('/en/demo', $this->validInput())->assertRedirect('https://dev-platform.test/demo/launch/abc');

        Http::assertSent(fn (ClientRequest $r) => str_starts_with($r->url(), 'https://dev-platform.test/') && $r->hasHeader('X-Api-Key', 'dev-key'));
    }

    // ---- Registration prefill ----

    private function fakePrefill(array|int $prefill): void
    {
        Http::fake([
            'gym-platform.test/api/v1/demo-sessions/options' => Http::response($this->demoOptions()),
            'gym-platform.test/api/v1/demo-sessions/' . self::DEMO_REF . '/prefill' => is_int($prefill)
                ? Http::response(['success' => false, 'message' => 'Not found.'], $prefill)
                : Http::response(['success' => true, 'data' => $prefill]),
            'gym-platform.test/api/v1/gym-registrations' => Http::response([
                'success' => true,
                'message' => 'ok',
                'data' => ['reference' => str_repeat('d', 64), 'status' => 'draft', 'current_step' => 1, 'can_edit' => true],
            ], 201),
        ]);
    }

    public function test_valid_demo_ref_prefills_registration_and_is_sent_with_the_draft(): void
    {
        $this->fakePrefill([
            'gym_name' => 'Iron Temple Fitness',
            'owner_name' => 'Rania Haddad',
            'country' => 'JO',
            'locale' => 'en',
            'business_type' => 'ladies_gym',
        ]);

        $this->get('/en/register?source=demo&demo_ref=' . self::DEMO_REF . '&trial=60')->assertOk()
            ->assertSee('Welcome back from the demo.')
            ->assertSee('name="owner_name" value="Rania Haddad"', false)
            ->assertSee('id="gym_name_en" value="Iron Temple Fitness"', false)
            ->assertSee('name="country" value="Jordan"', false)
            ->assertSee('<option value="ladies_only" selected', false)
            ->assertSee('registration_viewed_from_demo', false);

        $this->postJson('/api/v1/registration/start', ['billing_cycle' => 'monthly'])->assertOk();

        Http::assertSent(fn (ClientRequest $r) => $r->url() === 'https://gym-platform.test/api/v1/gym-registrations'
            && $r['source'] === 'demo'
            && $r['demo_ref'] === self::DEMO_REF);
    }

    public function test_arabic_gym_name_and_other_country_prefill(): void
    {
        $this->fakePrefill([
            'gym_name' => 'نادي القمة',
            'owner_name' => 'رانيا حداد',
            'country' => 'OTHER',
            'locale' => 'ar',
            'business_type' => 'gym',
        ]);

        $this->get('/ar/register?source=demo&demo_ref=' . self::DEMO_REF)->assertOk()
            ->assertSee('name="gym_name[ar]" value="نادي القمة"', false)
            ->assertSee('id="gym_name_en" value=""', false)
            ->assertSee('name="country" value=""', false)
            ->assertSee('أهلاً بعودتك من العرض التجريبي');
    }

    public function test_erased_demo_ref_shows_the_normal_form(): void
    {
        $this->fakePrefill(404);

        $this->get('/en/register?source=demo&demo_ref=' . self::DEMO_REF)->assertOk()
            ->assertDontSee('Welcome back from the demo.')
            ->assertSee('name="owner_name" value=""', false)
            ->assertSee('name="country" value="Egypt"', false);
    }

    public function test_invalid_demo_ref_is_ignored_without_calling_the_platform(): void
    {
        Http::fake();

        $this->get('/en/register?source=demo&demo_ref=not-a-uuid')->assertOk()
            ->assertDontSee('Welcome back from the demo.')
            ->assertDontSee('registration_viewed_from_demo', false);

        // The page still loads the registration form options; nothing about the demo.
        Http::assertNotSent(fn (ClientRequest $r) => str_contains($r->url(), '/demo-sessions'));
    }

    public function test_normal_registration_draft_carries_no_demo_fields(): void
    {
        $this->fakePrefill(404);

        $this->postJson('/api/v1/registration/start', ['billing_cycle' => 'monthly'])->assertOk();

        Http::assertSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/gym-registrations')
            && $r['source'] === 'marketing_site'
            && ! isset($r['demo_ref']));
    }
}
