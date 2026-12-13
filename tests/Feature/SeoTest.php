<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Technical SEO guarantees for the public marketing pages.
 */
class SeoTest extends TestCase
{
    use DatabaseTransactions;

    private const INDEXABLE = ['', '/faq', '/register', '/privacy', '/terms', '/legal', '/legal/cookies', '/legal/data-processing', '/legal/data-retention', '/compare', '/compare/gymivida-vs-spreadsheets', '/compare/gymivida-vs-traditional-gym-management', '/compare/gymivida-vs-competitors'];

    protected function setUp(): void
    {
        parent::setUp();

        // Same approach as GymRegistrationFlowTest: pages render real plans/FAQs from MySQL.
        $this->useMarketingDatabase();
    }

    public function test_indexable_pages_have_unique_titles_descriptions_and_language_alternates(): void
    {
        $titles = [];
        $descriptions = [];

        foreach (['en', 'ar'] as $locale) {
            foreach (self::INDEXABLE as $path) {
                $url = url("/$locale$path");
                $html = $this->get("/$locale$path")->assertOk()->getContent();

                $this->assertMatchesRegularExpression('/<html lang="'.$locale.'" dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"/', $html);
                $this->assertStringContainsString('<meta name="robots" content="index, follow', $html, $url);
                $this->assertStringContainsString('<link rel="canonical" href="'.$url.'">', $html, $url);
                $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="'.url("/en$path").'">', $html, $url);
                $this->assertStringContainsString('<link rel="alternate" hreflang="ar" href="'.url("/ar$path").'">', $html, $url);
                $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="'.url("/en$path").'">', $html, $url);
                $this->assertStringContainsString('<meta property="og:url" content="'.$url.'">', $html, $url);

                preg_match('/<title>(.*?)<\/title>/s', $html, $t);
                preg_match('/<meta name="description" content="(.*?)">/s', $html, $d);
                $titles[] = $t[1];
                $descriptions[] = $d[1];

                // exactly one H1 (the nav logo is no longer an H1)
                $this->assertSame(1, substr_count($html, '<h1'), "$url should have one <h1>");

                // valid JSON-LD
                preg_match('/<script type="application\/ld\+json">\s*(.*?)\s*<\/script>/s', $html, $ld);
                $this->assertNotEmpty($ld, $url);
                $schema = json_decode($ld[1], true, flags: JSON_THROW_ON_ERROR);
                $this->assertSame('https://schema.org', $schema['@context'] ?? null, $url);
                $types = array_column($schema['@graph'], '@type');
                $this->assertContains('Organization', $types);
                $this->assertContains('WebPage', $types);
                $this->assertContains($path === '' ? 'SoftwareApplication' : 'BreadcrumbList', $types, $url);
            }
        }

        $this->assertSame(count($titles), count(array_unique($titles)), 'titles must be unique');
        $this->assertSame(count($descriptions), count(array_unique($descriptions)), 'descriptions must be unique');
    }

    public function test_language_switcher_uses_crawlable_links(): void
    {
        $html = $this->get('/en/faq')->getContent();

        $this->assertStringContainsString('href="'.url('/ar/faq').'" hreflang="ar"', $html);
    }

    public function test_trailing_slash_redirects_permanently(): void
    {
        // The test client strips trailing slashes, so send raw requests through the kernel.
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);

        $response = $kernel->handle(\Illuminate\Http\Request::create(rtrim(config('app.url'), '/').'/en/faq/'));
        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame(url('/en/faq'), $response->headers->get('Location'));

        $response = $kernel->handle(\Illuminate\Http\Request::create(rtrim(config('app.url'), '/').'/ar/?plan=pro'));
        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame(url('/ar').'?plan=pro', $response->headers->get('Location'));
    }

    public function test_private_and_removed_pages_are_not_indexable(): void
    {
        $this->get('/en/register/success')->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get('/en/service-details')->assertNotFound();
        $this->get('/en/portfolio-details')->assertNotFound();
    }
}
