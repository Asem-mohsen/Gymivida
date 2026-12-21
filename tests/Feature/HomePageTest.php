<?php

namespace Tests\Feature;

use App\Models\ComparisonRow;
use App\Models\Faq;
use App\Services\ComparisonService;
use App\Services\ProductService;
use DOMDocument;
use DOMXPath;
use Tests\TestCase;

/**
 * The /{locale} home page: sections in the canvas order, every /pricing feature with a
 * working tooltip hook, billing-aware sign-up links, compare figures from the compare data,
 * the eight FAQs and the contact form wiring, in both languages.
 */
class HomePageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->useMarketingDatabase();
        ComparisonRow::forgetPublicCaches();
        Faq::forgetPublicCaches();
    }

    private function xpath(string $html): DOMXPath
    {
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();

        return new DOMXPath($doc);
    }

    public function test_sections_render_in_order_with_one_h1_and_no_missing_keys(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $html = $this->get("/$locale")->assertOk()->getContent();

            $this->assertMatchesRegularExpression('/<html lang="'.$locale.'" dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"/', $html);
            $this->assertSame(1, substr_count($html, '<h1'), "$locale: one h1");
            $this->assertDoesNotMatchRegularExpression('/\bhomepage\.[a-z_]+\.[a-z_.]+/', strip_tags($html), "$locale: untranslated key");
            $this->assertStringNotContainsString(':days', $html);

            $positions = array_map(fn ($id) => strpos($html, 'id="'.$id.'"'), ['top', 'product', 'pricing', 'compare', 'faq', 'book-demo', 'contact']);
            $this->assertNotContains(false, $positions, "$locale: every section is there");
            $sorted = $positions;
            sort($sorted);
            $this->assertSame($sorted, $positions, "$locale: sections in the canvas order");

            // Old home anchors that other pages still link to
            foreach (['services', 'system', 'about', 'why-us', 'faqs', 'pricing-compare', 'compare-gymivida'] as $anchor) {
                $this->assertStringContainsString('id="'.$anchor.'"', $html, "$locale: #$anchor");
            }
        }
    }

    public function test_every_pricing_feature_has_a_described_info_button(): void
    {
        foreach (['en', 'ar'] as $locale) {
            app()->setLocale($locale);
            $service = app(ProductService::class);
            $features = $service->getComparisonFeatures($service->getActiveProductsWithFeatures());

            $html = $this->get("/$locale")->assertOk()->getContent();
            $x = $this->xpath($html);

            $buttons = $x->query('//table[contains(@class, "hp-plans")]//button[contains(@class, "hp-tip__btn")]');
            $this->assertSame(count($features), $buttons->length, "$locale: one info button per /pricing feature");
            $this->assertGreaterThan(0, $buttons->length);

            foreach ($buttons as $i => $button) {
                $tip = $x->query('//*[@id="'.$button->getAttribute('aria-describedby').'"]')->item(0);
                $this->assertNotNull($tip, "$locale: tooltip $i exists");
                $this->assertSame('tooltip', $tip->getAttribute('role'));
                $this->assertSame(trim((string) $features[$i]['description']), trim($tip->textContent), "$locale: tooltip $i text, same order as /pricing");
                $this->assertSame('button', $button->getAttribute('type'));
            }
        }
    }

    public function test_billing_switch_and_sign_up_links(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $html = $this->get("/$locale")->assertOk()->getContent();
            $x = $this->xpath($html);

            $yearly = $x->query('//*[@id="billingToggle"]//button[@data-billing="yearly"]')->item(0);
            $monthly = $x->query('//*[@id="billingToggle"]//button[@data-billing="monthly"]')->item(0);
            $this->assertSame('true', $yearly->getAttribute('aria-pressed'), "$locale: yearly by default");
            $this->assertSame('false', $monthly->getAttribute('aria-pressed'));

            $links = $x->query('//table[contains(@class, "hp-plans")]//a[contains(@class, "js-get-started")]');
            $this->assertSame(3, $links->length, "$locale: a trial button for every plan, Enterprise too");
            foreach ($links as $link) {
                $this->assertMatchesRegularExpression('#/'.$locale.'/register\?plan=[a-z]+&billing=yearly$#', $link->getAttribute('href'));
            }

            $this->assertSame(3, $x->query('//table[contains(@class, "hp-plans")]//*[contains(@class, "js-price-amount")][@data-monthly and @data-yearly]')->length);
            $this->assertStringContainsString('partials.pricing-scripts', file_get_contents(resource_path('views/index.blade.php')));
        }

        $ar = $this->get('/ar')->getContent();
        foreach (['الأساسية', 'الاحترافية', 'المؤسسات'] as $plan) {
            $this->assertStringContainsString($plan, $ar);
        }
    }

    public function test_compare_section_uses_the_compare_data(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $service = app(ComparisonService::class);
            $rows = $service->rows($locale);
            $summary = $service->gymividaSummary($rows);

            $html = $this->get("/$locale")->assertOk()->getContent();
            preg_match('/<section id="compare".*?<\/section>/s', $html, $m);
            $this->assertNotEmpty($m);

            foreach (['available', 'partial', 'planned'] as $status) {
                $this->assertMatchesRegularExpression('/hp-summary__item--'.$status.'">\s*<dt>[^<]*<\/dt>\s*<dd>'.($summary[$status] ?? 0).'<\/dd>/', $m[0], "$locale $status count");
            }
            $this->assertStringContainsString(e(__('homepage.compare.out_of', ['total' => $rows->count()], $locale)), $m[0]);
            $this->assertSame(10, substr_count($m[0], '<th scope="row"'), "$locale: ten rows");
        }
    }

    public function test_faq_shows_the_eight_canvas_questions_with_one_open(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $x = $this->xpath($this->get("/$locale")->assertOk()->getContent());

            $buttons = $x->query('//*[@data-hp-accordion]//button[@aria-expanded]');
            $this->assertSame(8, $buttons->length, "$locale: eight questions");
            $this->assertSame(1, $x->query('//*[@data-hp-accordion]//button[@aria-expanded="true"]')->length, "$locale: first one open");

            foreach ($buttons as $button) {
                $panel = $x->query('//*[@id="'.$button->getAttribute('aria-controls').'"]')->item(0);
                $this->assertNotNull($panel);
                $this->assertNotSame('', trim($panel->textContent), "$locale: every answer has text");
            }

            $this->assertSame(1, $x->query('//section[@id="faq"]//a[@href="'.route('faqs', ['locale' => $locale]).'"]')->length, "$locale: link to /faq");
        }
    }

    public function test_contact_form_keeps_its_fields_and_handler(): void
    {
        config(['app.calendly_url' => 'https://calendly.com/gymivida/30min']);

        foreach (['en', 'ar'] as $locale) {
            $html = $this->get("/$locale")->assertOk()->getContent();
            $x = $this->xpath($html);

            foreach (['name' => true, 'email' => true, 'phone' => false, 'subject' => false, 'message' => true] as $field => $required) {
                $input = $x->query('//form[@id="contactForm"]//*[@name="'.$field.'"]')->item(0);
                $this->assertNotNull($input, "$locale: $field");
                $this->assertSame($required, $input->hasAttribute('required'), "$locale: $field required");
                $this->assertSame($field.'-error', $input->getAttribute('aria-describedby'));
                $this->assertNotNull($x->query('//label[@for="'.$input->getAttribute('id').'"]')->item(0), "$locale: $field label");
            }
            $this->assertSame('ltr', $x->query('//input[@name="email"]')->item(0)->getAttribute('dir'));
            $this->assertSame('ltr', $x->query('//input[@name="phone"]')->item(0)->getAttribute('dir'));
            $this->assertStringContainsString("fetch('/api/v1/contact'", $html);
            $this->assertStringContainsString('calendly-inline-widget', $html);
        }
    }

    public function test_header_language_link_and_footer_social_and_affiliate_links(): void
    {
        foreach (['en' => ['ar', 'العربية'], 'ar' => ['en', 'English']] as $locale => [$other, $name]) {
            $x = $this->xpath($this->get("/$locale?utm_source=test")->assertOk()->getContent());

            $lang = $x->query('//header//a[contains(@class, "hp-header__lang")]');
            $this->assertSame(1, $lang->length, "$locale: one language link");
            $this->assertSame($name, trim($lang->item(0)->textContent));
            $this->assertSame($other, $lang->item(0)->getAttribute('lang'));
            $this->assertSame(url("/$other").'?utm_source=test', $lang->item(0)->getAttribute('href'), "$locale: same page, query kept");
            $this->assertSame(0, $x->query('//header//img[contains(@class, "lang-flag")]')->length, "$locale: no flag dropdown");

            foreach (['gymivida_facebook', 'gymivida_instagram', 'gymivida_linkedin'] as $key) {
                $this->assertSame(1, $x->query('//footer//a[@href="'.config("app.$key").'"]')->length, "$locale footer: $key");
            }
            $this->assertSame(1, $x->query('//footer//a[@data-gv-out and contains(@href, "affiliate")]')->length, "$locale footer: affiliate link");
        }
    }
}
