<?php

namespace Tests\Feature;

use App\Support\LegalDocuments;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Legal pages: both languages exist, they name the registered operator
 * (docs/legal/company-details.md), use only the real mailboxes, and are linked
 * from the footer, the registration consent and the sitemap.
 */
class LegalPagesTest extends TestCase
{
    use DatabaseTransactions;

    private const PATHS = ['/terms', '/privacy', '/legal', '/legal/cookies', '/legal/data-processing', '/legal/data-retention'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->useMarketingDatabase();
    }

    public function test_every_legal_page_renders_in_both_languages_with_company_details(): void
    {
        $operator = ['en' => 'Pyraven Software Solutions', 'ar' => 'بيرافين للحلول البرمجية'];

        foreach (['en', 'ar'] as $locale) {
            foreach (self::PATHS as $path) {
                $html = $this->get("/$locale$path")->assertOk()->getContent();
                $where = "$locale$path";

                $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', $html, $where);
                $this->assertStringContainsString($operator[$locale], $html, $where);
                $this->assertStringContainsString('info@pyraven.com', $html, $where);
                $this->assertStringNotContainsString('support@gymivida.com', $html, $where);
                $this->assertStringNotContainsString('Smart City', $html, $where);
                $this->assertStringNotContainsString('المدينة الذكية', $html, $where);
                $this->assertDoesNotMatchRegularExpression('/\{(support_email|legal_email|phone|route:[a-z_.]+)\}/', $html, "$where has an unfilled placeholder");
                $this->assertStringNotContainsString('Premium', $html, $where);
            }
        }
    }

    public function test_documents_exist_in_both_languages_with_the_same_sections(): void
    {
        foreach (array_keys(LegalDocuments::DOCUMENTS) as $slug) {
            $en = LegalDocuments::render($slug, 'en')['toc'];
            $ar = LegalDocuments::render($slug, 'ar')['toc'];

            $this->assertNotEmpty($en, $slug);

            // Markdown must be fully rendered: no literal bold markers or table pipes.
            foreach (['en', 'ar'] as $locale) {
                $html = LegalDocuments::render($slug, $locale)['html'];
                $this->assertStringNotContainsString('**', $html, "$slug.$locale has unrendered bold");
                $this->assertDoesNotMatchRegularExpression('/^\s*\|/m', $html, "$slug.$locale has an unrendered table");
            }
            $this->assertSame(array_column($en, 'id'), array_column($ar, 'id'), "$slug: English and Arabic sections differ");
        }
    }

    public function test_terms_state_registration_number_address_plans_and_data_export(): void
    {
        $en = $this->get('/en/terms')->getContent();
        $ar = $this->get('/ar/terms')->getContent();

        foreach (['271331', '773-819-363', 'Dr. Mahmoud Ibrahim Street', 'Starter', 'Professional', 'Enterprise', 'Excel', 'id="refund-policy"'] as $needle) {
            $this->assertStringContainsString($needle, $en);
        }
        foreach (['271331', 'شارع الدكتور محمود إبراهيم', 'الأساس', 'المحترف', 'النخبة', 'Excel', 'id="refund-policy"'] as $needle) {
            $this->assertStringContainsString($needle, $ar);
        }
    }

    public function test_footer_links_to_legal_pages_names_the_operator_and_offers_cookie_settings(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $html = $this->get("/$locale")->assertOk()->getContent();

            foreach (['terms', 'privacy', 'legal.cookies', 'legal.index', 'legal.data_processing', 'legal.data_retention'] as $route) {
                $this->assertStringContainsString('href="'.route($route, ['locale' => $locale]).'"', $html, "$locale footer: $route");
            }
            $this->assertStringContainsString('href="'.route('terms', ['locale' => $locale]).'#refund-policy"', $html);
            $this->assertStringContainsString('271331', $html);
            $this->assertStringContainsString('data-cookie-settings', $html);
            $this->assertStringContainsString('id="cookie-consent"', $html);
        }
    }

    public function test_analytics_defaults_to_no_consent(): void
    {
        config(['services.marketing.ga4_measurement_id' => 'G-TEST123']);
        $html = $this->get('/en')->getContent();

        $this->assertMatchesRegularExpression("/gtag\('consent', 'default'.*?gtag\('config'/s", $html);
        $this->assertStringContainsString('cookie-consent.js', $html);
    }

    public function test_registration_consent_links_to_terms_and_privacy(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $html = $this->get("/$locale/register")->assertOk()->getContent();

            $this->assertMatchesRegularExpression('/<input type="checkbox" name="confirm" value="1" required>/', $html);
            $this->assertStringContainsString('<a href="'.route('terms', ['locale' => $locale]).'" target="_blank" rel="noopener">'.__('registration.terms_link', [], $locale).'</a>', $html);
            $this->assertStringContainsString('<a href="'.route('privacy', ['locale' => $locale]).'" target="_blank" rel="noopener">'.__('registration.privacy_link', [], $locale).'</a>', $html);
            $this->assertStringNotContainsString('approval and payment', $html);
        }
    }

    public function test_contact_and_demo_forms_link_to_the_privacy_policy(): void
    {
        // The demo form (and its notice) renders only when the platform's options load: fake
        // them so the test doesn't depend on gymivida.com being reachable.
        config([
            'services.gym_platform.url' => 'https://gym-platform.test',
            'services.gym_platform.api_key' => 'test-key',
            'services.gym_platform.demo.url' => null,
            'services.gym_platform.demo.api_key' => null,
        ]);
        \Illuminate\Support\Facades\Http::fake([
            'gym-platform.test/api/v1/demo-sessions/options' => \Illuminate\Support\Facades\Http::response(['success' => true, 'data' => [
                'countries' => [['code' => 'EG', 'name' => ['en' => 'Egypt', 'ar' => 'مصر'], 'currency' => 'EGP']],
                'trial_days' => 60,
                'session_hours' => 24,
            ]]),
        ]);

        foreach (['en', 'ar'] as $locale) {
            $privacy = 'href="'.route('privacy', ['locale' => $locale]).'"';

            $this->assertStringContainsString($privacy, $this->get("/$locale")->getContent());
            $this->assertStringContainsString('form-privacy-notice', $this->get("/$locale")->getContent());
            $this->assertStringContainsString('form-privacy-notice', $this->get("/$locale/demo")->getContent());
        }
    }

    public function test_legal_pages_are_in_the_sitemap(): void
    {
        // Reads the committed file (php artisan sitemap:generate) rather than rewriting it.
        $sitemap = file_get_contents(public_path('sitemap.xml'));

        foreach (['en', 'ar'] as $locale) {
            foreach (self::PATHS as $path) {
                $this->assertStringContainsString(url("/$locale$path"), $sitemap);
            }
        }
    }
}
