<?php

namespace Tests\Feature;

use App\Models\ContactUs;
use App\Models\User;
use App\Services\ContactUsService;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Stephenjude\FilamentTwoFactorAuthentication\Actions\EnableTwoFactorAuthentication;
use Stephenjude\FilamentTwoFactorAuthentication\Middleware\EnforceTwoFactorSetup;
use Stephenjude\FilamentTwoFactorAuthentication\Pages\Recovery;
use Tests\TestCase;

/** GYM-230: who can open the admin, and what the public API allows. */
class AdminSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->useMarketingDatabase();
        config(['admin.emails' => ['admin@example.com']]);
    }

    private function user(string $email): User
    {
        return User::factory()->create(['email' => $email]);
    }

    private function userWithTwoFactor(): User
    {
        $user = $this->user('admin@example.com');
        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        session()->flush(); // setting it up counts as passing it once

        return $user->fresh();
    }

    public function test_only_listed_addresses_open_the_admin_and_horizon(): void
    {
        $admin = $this->user('Admin@Example.com');
        $other = $this->user('someone@example.com');

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($other)->get('/admin')->assertForbidden();
        $this->assertTrue($admin->can('viewHorizon'));
        $this->assertFalse($other->can('viewHorizon'));

        config(['admin.emails' => []]);
        $this->actingAs($admin)->get('/admin')->assertForbidden();
    }

    public function test_two_factor_is_required_in_production(): void
    {
        foreach (['production' => true, 'local' => false] as $environment => $required) {
            putenv("APP_ENV=$environment");
            $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = $environment;
            $this->assertSame($required, (require config_path('admin.php'))['require_two_factor'], $environment);
        }
        putenv('APP_ENV=testing');
        $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'testing';

        // Without two-factor, the person is sent to set it up.
        \Illuminate\Support\Facades\Route::middleware(['web', 'panel:admin', EnforceTwoFactorSetup::class])->get('/admin/behind-two-factor', fn () => 'in');
        $this->actingAs($this->user('admin@example.com'))->get('/admin/behind-two-factor')->assertRedirect('/admin/two-factor-setup');
    }

    public function test_a_person_with_two_factor_must_pass_the_challenge(): void
    {
        $this->actingAs($this->userWithTwoFactor())->get('/admin')->assertRedirect('/admin/two-factor-challenge');
    }

    public function test_sign_in_then_set_up_two_factor_then_use_the_admin(): void
    {
        config(['admin.require_two_factor' => true]);
        $user = $this->user('admin@example.com');
        $user->forceFill(['password' => bcrypt('Test-only-2026!')])->save();

        Livewire::test(\Filament\Pages\Auth\Login::class)
            ->fillForm(['email' => 'admin@example.com', 'password' => 'wrong'])->call('authenticate')->assertHasFormErrors(['email'])
            ->fillForm(['email' => 'admin@example.com', 'password' => 'Test-only-2026!'])->call('authenticate')->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($user);
        $this->get('/admin/two-factor-setup')->assertOk();

        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        ContactUs::create(['name' => 'Owner', 'email' => 'owner@example.com', 'message' => 'Hi', 'status' => 'new']);
        foreach (['', '/contactuses', '/comparison-rows/create', '/documentations', '/faqs', '/features', '/products', '/profile', '/sitemap-manager'] as $page) {
            $this->get('/admin'.$page)->assertOk();
        }
    }

    public function test_a_recovery_code_works_once(): void
    {
        $user = $this->userWithTwoFactor();
        $code = $user->recoveryCodes()[0];
        $this->actingAs($user);

        Livewire::test(Recovery::class)->set('data.recovery_code', $code)->call('authenticate')->assertHasNoErrors();
        $this->assertNotContains($code, $user->fresh()->recoveryCodes());
        $this->assertCount(8, $user->fresh()->recoveryCodes());

        $this->actingAs($user->fresh());
        Livewire::test(Recovery::class)->set('data.recovery_code', $code)->call('authenticate')->assertHasErrors('data.recovery_code');
    }

    public function test_public_api_routes_are_rate_limited(): void
    {
        foreach (['/api/v1/contact' => 5, '/api/subscription/upgrade' => 10] as $path => $limit) {
            for ($i = 0; $i < $limit; $i++) {
                $this->postJson($path)->assertStatus(422);
            }
            $this->postJson($path)->assertStatus(429);
            // Another visitor behind the same web server is not affected.
            $this->withHeader('X-Forwarded-For', '203.0.113.9')->postJson($path)->assertStatus(422);
            $this->flushHeaders();
        }
    }

    public function test_registration_email_carries_no_token_and_the_old_check_is_gone(): void
    {
        Mail::fake();
        $contact = ContactUs::create(['name' => 'Owner', 'email' => 'owner@example.com', 'message' => 'Hi', 'status' => 'new']);

        $this->assertTrue(app(ContactUsService::class)->sendRegistrationEmail($contact));

        Mail::assertSent(\App\Mail\CompleteRegistrationMail::class, fn ($mail) => ! str_contains($mail->render(), 'token='));
        $this->assertNull($contact->fresh()->registration_token);
        $this->postJson('/api/v1/verify-registration-token', ['token' => 'x'])->assertNotFound();
    }
}
