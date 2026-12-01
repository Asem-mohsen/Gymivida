<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SocialRegistrationTest extends TestCase
{
    use DatabaseTransactions;

    private string $reference;

    protected function setUp(): void
    {
        parent::setUp();

        // Same setup as GymRegistrationFlowTest: the register page reads products from MySQL.
        config([
            'services.gym_platform.url' => 'https://gym-platform.test',
            'services.gym_platform.api_key' => 'test-key',
            'services.gym_platform.social_registration.enabled' => true,
        ]);
        $this->useMarketingDatabase();

        $this->reference = str_repeat('r', 64);
    }

    private function draft(array $overrides = []): array
    {
        return array_merge([
            'reference' => $this->reference,
            'status' => 'draft',
            'current_step' => 1,
            'can_edit' => true,
        ], $overrides);
    }

    private function pendingSession(array $overrides = []): array
    {
        return [
            'gym_registration.token' => $this->reference,
            'gym_registration.social_oauth' => array_merge([
                'state' => str_repeat('s', 64),
                'provider' => 'google',
                'locale' => 'en',
                'token' => $this->reference,
                'expires_at' => now()->addMinutes(5)->getTimestamp(),
            ], $overrides),
        ];
    }

    public function test_buttons_and_routes_are_off_when_disabled(): void
    {
        config(['services.gym_platform.social_registration.enabled' => false]);

        $this->get('/en/register')->assertOk()
            ->assertDontSee('data-social-provider', false)
            ->assertSee('name="owner_password"', false);

        $this->post('/auth/social/google')->assertNotFound();
        $this->get('/auth/social/callback?code=x&state=y')->assertNotFound();
    }

    public function test_buttons_render_in_english_and_arabic_when_enabled(): void
    {
        $this->get('/en/register')->assertOk()
            ->assertSee('Continue with Google')
            ->assertSee('Continue with Facebook')
            ->assertSee('id="social-auth-form-google"', false)
            ->assertSee('id="social-auth-form-facebook"', false);

        $this->get('/ar/register')->assertOk()
            ->assertSee('المتابعة باستخدام Google')
            ->assertSee('المتابعة باستخدام Facebook');
    }

    public function test_unknown_provider_is_rejected(): void
    {
        $this->post('/auth/social/twitter')->assertNotFound();
    }

    public function test_start_creates_draft_and_redirects_to_platform(): void
    {
        Http::fake([
            'gym-platform.test/api/v1/gym-registrations' => Http::response(['success' => true, 'data' => $this->draft()], 201),
            'gym-platform.test/api/v1/gym-registrations/*/social/start' => Http::response([
                'success' => true,
                'data' => ['authorize_url' => 'https://gym-platform.test/auth/registration-social/google?ticket=abc'],
            ]),
        ]);

        $response = $this->post('/auth/social/google', ['locale' => 'ar', 'billing_cycle' => 'yearly']);

        $response->assertRedirect('https://gym-platform.test/auth/registration-social/google?ticket=abc');
        $pending = session('gym_registration.social_oauth');
        $this->assertSame('google', $pending['provider']);
        $this->assertSame('ar', $pending['locale']);
        $this->assertSame(64, strlen($pending['state']));

        Http::assertSent(function (ClientRequest $request) use ($pending) {
            return str_ends_with($request->url(), '/api/v1/gym-registrations/' . $this->reference . '/social/start')
                && $request->hasHeader('X-Api-Key', 'test-key')
                && $request['provider'] === 'google'
                && $request['state'] === $pending['state']
                && $request['return_url'] === route('registration.social.callback');
        });
    }

    public function test_start_refuses_authorize_url_on_another_host(): void
    {
        Http::fake([
            'gym-platform.test/api/v1/gym-registrations' => Http::response(['success' => true, 'data' => $this->draft()], 201),
            'gym-platform.test/api/v1/gym-registrations/*/social/start' => Http::response([
                'success' => true,
                'data' => ['authorize_url' => 'https://evil.test/phish'],
            ]),
        ]);

        $this->post('/auth/social/facebook', ['locale' => 'en'])
            ->assertRedirect('/en/register')
            ->assertSessionHas('social_error');

        $this->assertNull(session('gym_registration.social_oauth'));
    }

    public function test_callback_exchanges_code_and_returns_to_form(): void
    {
        Http::fake([
            'gym-platform.test/api/v1/gym-registrations/*/social/exchange' => Http::response([
                'success' => true,
                'data' => $this->draft(['social_account' => ['provider' => 'google', 'email' => 'owner@example.com', 'email_verified' => true]]),
            ]),
        ]);

        $code = str_repeat('c', 48);
        $this->withSession($this->pendingSession())
            ->get('/auth/social/callback?code=' . $code . '&state=' . str_repeat('s', 64))
            ->assertRedirect('/en/register')
            ->assertSessionHas('social_success');

        Http::assertSent(fn (ClientRequest $request) => str_ends_with($request->url(), '/social/exchange')
            && $request['code'] === $code
            && $request->hasHeader('X-Api-Key', 'test-key'));
        $this->assertNull(session('gym_registration.social_oauth'));
    }

    public function test_callback_with_wrong_state_never_calls_platform(): void
    {
        Http::fake();

        $this->withSession($this->pendingSession())
            ->get('/auth/social/callback?code=' . str_repeat('c', 48) . '&state=' . str_repeat('x', 64))
            ->assertRedirect('/en/register')
            ->assertSessionHas('social_error');

        Http::assertNothingSent();
    }

    public function test_state_cannot_be_used_twice(): void
    {
        Http::fake([
            'gym-platform.test/api/v1/gym-registrations/*/social/exchange' => Http::response(['success' => true, 'data' => $this->draft()]),
        ]);
        $url = '/auth/social/callback?code=' . str_repeat('c', 48) . '&state=' . str_repeat('s', 64);

        $this->withSession($this->pendingSession())->get($url)->assertSessionHas('social_success');
        $this->get($url)->assertSessionHas('social_error', __('registration.social_error_expired'));

        Http::assertSentCount(1);
    }

    public function test_callback_without_pending_state_is_expired(): void
    {
        Http::fake();

        $this->get('/auth/social/callback?code=' . str_repeat('c', 48) . '&state=' . str_repeat('s', 64))
            ->assertSessionHas('social_error', __('registration.social_error_expired'));

        Http::assertNothingSent();
    }

    public function test_expired_pending_state_is_rejected(): void
    {
        Http::fake();

        $this->withSession($this->pendingSession(['expires_at' => now()->subSecond()->getTimestamp()]))
            ->get('/auth/social/callback?code=' . str_repeat('c', 48) . '&state=' . str_repeat('s', 64))
            ->assertSessionHas('social_error', __('registration.social_error_expired'));

        Http::assertNothingSent();
    }

    public function test_provider_cancel_shows_localized_message(): void
    {
        Http::fake();

        $this->withSession($this->pendingSession(['locale' => 'ar', 'provider' => 'facebook']))
            ->get('/auth/social/callback?error=cancelled&state=' . str_repeat('s', 64))
            ->assertRedirect('/ar/register')
            ->assertSessionHas('social_error', trans('registration.social_error_cancelled', ['provider' => 'Facebook'], 'ar'));

        Http::assertNothingSent();
    }

    public function test_exchange_failure_maps_platform_error_code(): void
    {
        Http::fake([
            'gym-platform.test/api/v1/gym-registrations/*/social/exchange' => Http::response([
                'success' => false,
                'message' => 'Account exists',
                'error_code' => 'account_exists',
            ], 409),
        ]);

        $this->withSession($this->pendingSession())
            ->get('/auth/social/callback?code=' . str_repeat('c', 48) . '&state=' . str_repeat('s', 64))
            ->assertSessionHas('social_error', __('registration.social_error_account_exists', ['provider' => 'Google']));
    }

    public function test_social_error_is_handed_to_the_toast_not_an_inline_alert(): void
    {
        $message = __('registration.social_error_account_exists', ['provider' => 'Google']);

        $this->withSession(['social_error' => $message])
            ->get('/en/register')
            ->assertOk()
            ->assertSee('socialError: ' . json_encode($message), false)
            ->assertDontSee('<div class="registration-alert" role="alert">', false);
    }

    public function test_linked_draft_hides_password_and_locks_verified_email(): void
    {
        Http::fake([
            'gym-platform.test/api/v1/gym-registrations/*' => Http::response([
                'success' => true,
                'data' => $this->draft([
                    'owner_name' => 'Sara Owner',
                    'owner_email' => 'owner@example.com',
                    'social_account' => ['provider' => 'google', 'email' => 'owner@example.com', 'email_verified' => true],
                ]),
            ]),
        ]);

        $this->withSession(['gym_registration.token' => $this->reference])
            ->get('/en/register')
            ->assertOk()
            ->assertSee('Signed up with Google as owner@example.com')
            ->assertSee('id="btn-social-unlink"', false)
            ->assertDontSee('name="owner_password"', false)
            ->assertDontSee('data-social-provider', false)
            ->assertSee('value="owner@example.com" required  readonly', false)
            ->assertSee('Verified by Google');
    }

    public function test_verified_social_email_fills_the_field_even_if_owner_email_is_empty(): void
    {
        Http::fake([
            'gym-platform.test/api/v1/gym-registrations/*' => Http::response([
                'success' => true,
                'data' => $this->draft([
                    'owner_email' => null,
                    'social_account' => ['provider' => 'google', 'email' => 'owner@example.com', 'email_verified' => true],
                ]),
            ]),
        ]);

        $this->withSession(['gym_registration.token' => $this->reference])
            ->get('/ar/register')
            ->assertOk()
            ->assertSee('value="owner@example.com"', false)
            ->assertSee('id="owner-email-verified"', false)
            ->assertSee('تم التحقق عبر Google');
    }

    public function test_unverified_social_email_prefills_but_stays_editable(): void
    {
        Http::fake([
            'gym-platform.test/api/v1/gym-registrations/*' => Http::response([
                'success' => true,
                'data' => $this->draft([
                    'social_account' => ['provider' => 'facebook', 'email' => 'fb@example.com', 'email_verified' => false],
                ]),
            ]),
        ]);

        $this->withSession(['gym_registration.token' => $this->reference])
            ->get('/en/register')
            ->assertOk()
            ->assertSee('value="fb@example.com" required >', false)
            ->assertDontSee('id="owner-email-verified"', false);
    }

    public function test_social_success_is_handed_to_the_toast(): void
    {
        $message = __('registration.social_success', ['provider' => 'Google']);

        $this->withSession(['social_success' => $message])
            ->get('/en/register')
            ->assertOk()
            ->assertSee('socialSuccess: ' . json_encode($message), false)
            ->assertDontSee('registration-alert is-success', false);
    }

    public function test_unlink_proxies_to_platform(): void
    {
        Http::fake([
            'gym-platform.test/api/v1/gym-registrations/*/social' => Http::response(['success' => true, 'data' => $this->draft()]),
        ]);

        $this->withSession(['gym_registration.token' => $this->reference])
            ->postJson('/api/v1/registration/social/unlink')
            ->assertOk()
            ->assertJson(['success' => true]);

        Http::assertSent(fn (ClientRequest $request) => $request->method() === 'DELETE'
            && str_ends_with($request->url(), '/api/v1/gym-registrations/' . $this->reference . '/social'));
    }
}
