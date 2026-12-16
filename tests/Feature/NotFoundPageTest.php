<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Branded 404 in the site's layout, in the URL's language. */
class NotFoundPageTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.marketing.ga4_measurement_id' => 'G-X1VS4J5MM1',
            'services.marketing.ga4_legacy_measurement_id' => null,
        ]);
        $this->useMarketingDatabase();
    }

    private function assertBrandedNotFound(TestResponse $response, string $locale): void
    {
        $response->assertNotFound();
        $html = (string) $response->getContent();
        $dir = $locale === 'ar' ? 'rtl' : 'ltr';

        $this->assertStringContainsString("<html lang=\"{$locale}\" dir=\"{$dir}\">", $html);
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $html);
        $this->assertStringContainsString('https://www.googletagmanager.com/gtag/js?id=G-X1VS4J5MM1', $html, 'GA tag');
        $this->assertStringContainsString("gtag('consent', 'default'", $html, 'Consent Mode defaults first');
        $this->assertStringContainsString('id="cookie-consent"', $html, 'consent banner');
        $this->assertStringContainsString('data-cookie-settings', $html, '"Cookie settings" button');
        $this->assertStringContainsString('id="header"', $html, 'site header');
        $this->assertStringContainsString('id="footer"', $html, 'site footer');
        $this->assertStringNotContainsString('rel="canonical"', $html);
        $this->assertStringNotContainsString('application/ld+json', $html);

        app()->setLocale($locale);
        $this->assertStringContainsString(e(__('common.not_found.heading')), $html);
        foreach (['home' => "/{$locale}\"", 'demo' => "/{$locale}/demo\"", 'register' => "/{$locale}/register\""] as $what => $href) {
            $this->assertStringContainsString($href, $html, "link to {$what}");
        }
    }

    public function test_english_404(): void
    {
        $this->assertBrandedNotFound($this->get('/en/does-not-exist'), 'en');
        $this->assertStringContainsString('We couldn’t find that page', (string) $this->get('/en/does-not-exist')->getContent());
    }

    public function test_arabic_404_follows_the_url(): void
    {
        $response = $this->get('/ar/does-not-exist');

        $this->assertBrandedNotFound($response, 'ar');
        $this->assertStringContainsString('لم نجد هذه الصفحة', (string) $response->getContent());
        $this->assertStringNotContainsString('We couldn’t find that page', (string) $response->getContent());
    }

    public function test_deeper_unknown_arabic_urls_hit_the_same_page(): void
    {
        foreach (['/ar/compare/nope', '/ar/legal/nope', '/ar/demo/nope/deeper', '/ar/register/x'] as $uri) {
            $this->assertBrandedNotFound($this->get($uri), 'ar');
        }
    }

    public function test_abort_404_inside_a_page_uses_it_too(): void
    {
        Route::middleware('web')->get('/ar/test-abort-404', fn () => abort(404));

        $this->assertBrandedNotFound($this->get('/ar/test-abort-404'), 'ar');
    }

    public function test_urls_without_a_language_get_the_default(): void
    {
        $this->assertBrandedNotFound($this->get('/does-not-exist'), 'en');
    }

    public function test_other_methods_on_unknown_urls_stay_404_and_real_routes_keep_405(): void
    {
        $this->post('/ar/does-not-exist')->assertNotFound();
        $this->postJson('/api/v1/registration/does-not-exist')->assertNotFound();
        $this->delete('/en/pricing')->assertStatus(405);
    }

    public function test_api_clients_still_get_json(): void
    {
        $this->getJson('/api/v1/registration/does-not-exist')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }
}
