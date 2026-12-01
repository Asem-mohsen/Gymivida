<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ContactTurnstileTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'site-key-test',
            'services.turnstile.secret_key' => 'secret-key-test',
        ]);
        $this->useMarketingDatabase();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Turnstile Tester',
            'email' => 'turnstile-tester@example.com',
            'message' => 'Question about plans.',
            'locale' => 'en',
            'cf-turnstile-response' => 'token-abc',
        ], $overrides);
    }

    public function test_widget_renders_with_site_key_and_page_language(): void
    {
        $this->get('/ar')->assertOk()
            ->assertSee('class="cf-turnstile" data-sitekey="site-key-test" data-language="ar"', false)
            ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false)
            ->assertDontSee('secret-key-test');
    }

    public function test_widget_is_absent_when_disabled(): void
    {
        config(['services.turnstile.enabled' => false]);

        $this->get('/en')->assertOk()->assertDontSee('class="cf-turnstile"', false);
    }

    public function test_valid_token_is_verified_server_side_and_saves_the_message(): void
    {
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->postJson('/api/v1/contact', $this->payload())
            ->assertCreated();

        $this->assertDatabaseHas('contact_us', ['email' => 'turnstile-tester@example.com']);
        Http::assertSent(fn (ClientRequest $r) => $r['secret'] === 'secret-key-test'
            && $r['response'] === 'token-abc'
            && $r['remoteip'] === '203.0.113.9');
    }

    public function test_missing_token_is_rejected_without_calling_cloudflare(): void
    {
        Http::fake();

        $this->postJson('/api/v1/contact', $this->payload(['cf-turnstile-response' => null]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cf-turnstile-response']);

        Http::assertNothingSent();
        $this->assertDatabaseMissing('contact_us', ['email' => 'turnstile-tester@example.com']);
    }

    public function test_failed_token_is_rejected_in_the_page_language(): void
    {
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])]);

        $this->withHeader('Accept-Language', 'ar')
            ->postJson('/api/v1/contact', $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cf-turnstile-response']);

        $this->assertDatabaseMissing('contact_us', ['email' => 'turnstile-tester@example.com']);
    }
}
