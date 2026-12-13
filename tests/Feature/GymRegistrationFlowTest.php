<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GymRegistrationFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // phpunit.xml forces sqlite/:memory:; restore the real MySQL schema for these feature tests.
        config([
            'services.gym_platform.url' => 'https://gym-platform.test',
            'services.gym_platform.api_key' => 'test-key',
        ]);
        $this->useMarketingDatabase();
    }

    public function test_registration_page_renders_owner_password_fields(): void
    {
        $response = $this->get('/en/register?plan=professional&billing=yearly');

        $response->assertOk();
        $response->assertSee('name="owner_password"', false);
        $response->assertSee('name="owner_password_confirmation"', false);
    }

    public function test_registration_page_renders_in_arabic(): void
    {
        $response = $this->get('/ar/register');

        $response->assertOk();
        $response->assertSee('سجّل صالتك', false);
    }

    public function test_contact_form_does_not_accept_registration_link_flag(): void
    {
        $response = $this->postJson('/api/v1/contact', [
            'name' => 'Tester',
            'email' => 'tester-reg-flow@example.com',
            'message' => 'General inquiry about pricing.',
            'wants_registration_email' => true,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('contact_us', [
            'email' => 'tester-reg-flow@example.com',
            'wants_registration_email' => 0,
        ]);
    }

    public function test_start_proxies_to_gym_platform_with_api_key(): void
    {
        Http::fake([
            'gym-platform.test/api/v1/gym-registrations' => Http::response([
                'success' => true,
                'message' => 'ok',
                'data' => [
                    'reference' => str_repeat('z', 64),
                    'status' => 'draft',
                    'current_step' => 1,
                    'can_edit' => true,
                ],
            ], 201),
        ]);

        $response = $this->postJson('/api/v1/registration/start', [
            'external_plan_id' => '1',
            'billing_cycle' => 'monthly',
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://gym-platform.test/api/v1/gym-registrations'
                && $request->hasHeader('X-Api-Key', 'test-key');
        });
    }

    public function test_success_page_renders(): void
    {
        $this->get('/en/register/success')->assertOk();
    }

    public function test_form_has_three_steps_with_optional_media_and_social_on_gym_step(): void
    {
        $html = $this->get('/en/register')->assertOk()->getContent();

        $this->assertSame(3, substr_count($html, 'class="registration-step"'));
        $this->assertStringNotContainsString('data-step="4"', $html);
        $this->assertStringContainsString('More details', $html);

        // Media and social links live in step 2.
        $step2 = $this->between($html, 'data-step="2"', 'data-step="3"');
        $this->assertStringContainsString('id="media-input-gym_logo"', $step2);
        $this->assertStringContainsString('More images (optional)', $step2);
        $this->assertStringContainsString('name="x_url"', $step2);
        $this->assertStringContainsString(e("We'll create one from your gym's initials"), $step2);
        $this->assertStringNotContainsString('Please upload the gym logo', $html);
    }

    public function test_arabic_form_shows_three_step_labels(): void
    {
        $this->get('/ar/register')
            ->assertOk()
            ->assertSee('المالك', false)
            ->assertSee('النادي', false)
            ->assertSee('تفاصيل إضافية', false)
            ->assertSee('صور إضافية (اختياري)', false);
    }

    public function test_draft_from_old_five_step_form_resumes_on_last_step_with_data(): void
    {
        $token = str_repeat('a', 64);
        Http::fake([
            'gym-platform.test/api/v1/gym-registrations/'.$token => Http::response([
                'success' => true,
                'data' => [
                    'reference' => $token,
                    'status' => 'draft',
                    'current_step' => 5,
                    'can_edit' => true,
                    'gym_name' => ['en' => 'Iron House'],
                    'instagram_url' => 'https://instagram.com/ironhouse',
                    'media' => ['gym_logo' => ['url' => 'https://cdn.test/logo.png']],
                    'gym_type' => 'mixed',
                ],
            ]),
        ]);

        $html = $this->get('/en/register?token='.$token)->assertOk()->getContent();

        $this->assertStringContainsString('currentStep: 3,', $html);
        $this->assertMatchesRegularExpression('/data-step="3"\s*>/', $html);
        $this->assertStringContainsString('value="https://instagram.com/ironhouse"', $html);
        $this->assertStringContainsString('src="https://cdn.test/logo.png"', $html);
    }

    public function test_gym_step_forwards_social_links_and_reports_invalid_urls_by_field(): void
    {
        $token = str_repeat('b', 64);
        Http::fake([
            'gym-platform.test/api/v1/gym-registrations/'.$token.'/submit-step' => Http::response([
                'success' => true,
                'data' => ['next_step' => 3],
            ]),
        ]);

        $payload = [
            'step' => 2,
            'gym_name' => ['en' => 'Iron House'],
            'address' => ['en' => '1 Main St'],
            'phone' => '0100000000',
            'city' => 'Cairo',
            'country' => 'Egypt',
            'external_plan_id' => '1',
            'plan_name' => 'Basic',
            'billing_cycle' => 'monthly',
            'facebook_url' => 'https://facebook.com/ironhouse',
            'x_url' => 'https://x.com/ironhouse',
        ];

        $this->withSession(['gym_registration.token' => $token])
            ->postJson('/api/v1/registration/step', $payload)
            ->assertOk();

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/submit-step')
            && $request['step'] === 2
            && $request['facebook_url'] === 'https://facebook.com/ironhouse'
            && $request['x_url'] === 'https://x.com/ironhouse');

        $this->withSession(['gym_registration.token' => $token])
            ->postJson('/api/v1/registration/step', ['x_url' => 'not a url'] + $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['x_url']);
    }

    public function test_final_submit_needs_no_logo(): void
    {
        $token = str_repeat('c', 64);
        Http::fake([
            'gym-platform.test/api/v1/gym-registrations/'.$token.'/submit' => Http::response([
                'success' => true,
                'data' => ['status' => 'submitted'],
            ]),
        ]);

        $this->withSession(['gym_registration.token' => $token])
            ->postJson('/api/v1/registration/submit', [
                'gym_type' => 'mixed',
                'amenities' => ['pool'],
                'confirm' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'submitted');

        Http::assertSentCount(1);
    }

    private function between(string $html, string $from, string $to): string
    {
        $start = strpos($html, $from);
        $end = strpos($html, $to, $start);

        return substr($html, $start, $end - $start);
    }
}
