<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Documentation;
use App\Models\Faq;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Site recheck (2026-12-14): /pricing pages, unambiguous prices, upgrade mode only with a
 * token, noindex on /admin, localized PDF links and the 3-step registration FAQ.
 */
class SiteRecheckTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useMarketingDatabase();
    }

    /** One known plan (rolled back with the transaction): EGP 3,000/month or EGP 30,000/year. */
    private function onePlan(): Product
    {
        Product::query()->update(['is_active' => false]);
        $product = Product::query()->forceCreate([
            'name' => ['en' => 'Recheck Plan', 'ar' => 'باقة الاختبار'],
            'description' => ['en' => 'Test plan', 'ar' => 'باقة اختبار'],
            'monthly_price' => 3000,
            'yearly_price' => 30000,
            'currency' => 'EGP',
            'trial_period_days' => 60,
            'is_active' => true,
        ]);
        Cache::flush();

        return $product;
    }

    // ---- /pricing ----

    public function test_pricing_pages_are_indexable_with_canonical_and_hreflang(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $html = $this->get("/$locale/pricing")->assertOk()->getContent();

            $this->assertStringContainsString('<meta name="robots" content="index, follow', $html);
            $this->assertStringContainsString('<link rel="canonical" href="'.url("/$locale/pricing").'">', $html);
            $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="'.url('/en/pricing').'">', $html);
            $this->assertStringContainsString('<link rel="alternate" hreflang="ar" href="'.url('/ar/pricing').'">', $html);
            $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="'.url('/en/pricing').'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'), "/$locale/pricing has one H1");
            $this->assertStringContainsString('id="billingToggle"', $html, 'reuses the pricing section');
            $this->assertStringContainsString('class="comparison-table', $html, 'and the plan comparison');
            $this->assertStringContainsString('"BreadcrumbList"', $html);
        }
    }

    public function test_sitemap_lists_both_pricing_pages(): void
    {
        $xml = file_get_contents(public_path('sitemap.xml'));

        $this->assertStringContainsString('<loc>https://gymivida.pyraven.com/en/pricing</loc>', $xml);
        $this->assertStringContainsString('<loc>https://gymivida.pyraven.com/ar/pricing</loc>', $xml);
        $this->assertArrayHasKey('pricing', \App\Services\SeoService::PAGES);
    }

    public function test_cards_show_one_price_for_the_toggle_with_yearly_by_default(): void
    {
        $this->onePlan();

        $en = $this->get('/en/pricing')->assertOk()->getContent();
        $this->assertStringContainsString('<span class="amount js-price-amount" data-monthly="3,000" data-yearly="2,500">2,500</span>', $en);
        $this->assertStringContainsString('data-monthly="Billed monthly" data-yearly="EGP 30,000 billed yearly">EGP 30,000 billed yearly</p>', $en);
        $this->assertStringNotContainsString('or EGP', $en, 'no second, struck-through or duplicate price');
        $this->assertStringContainsString('data-billing="yearly" aria-pressed="true"', $en);
        $this->assertStringContainsString('data-billing="monthly" aria-pressed="false"', $en);
        $this->assertStringContainsString('Yearly <span class="pricing-toggle__save">· save 17%</span>', $en);

        $ar = $this->get('/ar/pricing')->assertOk()->getContent();
        // Arabic: "جنيه" after the number, and only there
        $this->assertMatchesRegularExpression('#js-price-amount[^>]*>2,500</span>\s*<span class="currency currency--after">جنيه</span>#u', $ar);
        $this->assertStringNotContainsString('<span class="currency">', $ar);
        $this->assertStringContainsString('>تُدفع سنويًا: 30,000 جنيه</p>', $ar);
        $this->assertStringContainsString('data-monthly="تُدفع شهريًا"', $ar);
    }

    public function test_one_trial_banner_replaces_the_per_card_trial_text(): void
    {
        $this->onePlan();

        $en = $this->get('/en/pricing')->assertOk()->getContent();
        $this->assertSame(1, substr_count($en, 'class="pricing-trial-banner"'));
        $this->assertStringContainsString('<strong>Every plan is free for 60 days.</strong> No card, no payment until day 61.', $en);
        $this->assertStringNotContainsString('days free trial', $en);
        $this->assertStringNotContainsString('No payments required upfront', $en);

        $this->get('/ar/pricing')->assertOk()
            ->assertSee('<strong>كل الباقات مجانًا لمدة ٦٠ يومًا.</strong> بدون بطاقة، وبدون دفع قبل اليوم ٦١.', false);
    }

    public function test_known_plans_get_their_highlights_badge_and_ctas_in_both_languages(): void
    {
        Product::query()->update(['is_active' => false]);
        foreach ([['Starter', 'الأساسية', 3000], ['Professional', 'الاحترافية', 5000], ['Enterprise', 'المؤسسات', 9000]] as [$en, $ar, $monthly]) {
            Product::query()->forceCreate([
                'name' => ['en' => $en, 'ar' => $ar],
                'description' => ['en' => 'DB description', 'ar' => 'وصف'],
                'monthly_price' => $monthly,
                'yearly_price' => $monthly * 10,
                'currency' => 'EGP',
                'trial_period_days' => 60,
                'is_active' => true,
            ]);
        }
        Cache::flush();

        $html = $this->get('/en/pricing')->assertOk()->getContent();
        $this->assertSame(15, substr_count($html, 'class="pricing-check"'), 'exactly five highlights per card');
        $this->assertStringContainsString('For small gyms and studios getting started.', $html);
        $this->assertStringContainsString('Everything in Starter, plus:', $html);
        $this->assertStringContainsString('Everything in Professional, plus:', $html);
        $this->assertSame(1, substr_count($html, 'class="featured-badge"'));
        $this->assertStringContainsString('>Most popular</div>', $html);
        $this->assertStringContainsString('plan=starter&amp;billing=yearly', $html);
        $this->assertStringContainsString('plan=professional&amp;billing=yearly', $html);
        $this->assertStringNotContainsString('plan=enterprise', $html, 'Enterprise talks to us instead');
        $this->assertStringContainsString('href="'.url('/en').'#book-demo"', $html);
        $this->assertStringContainsString('Talk to us', $html);
        $this->assertStringContainsString('href="#pricing-compare"', $html);
        $this->assertStringNotContainsString('DB description', $html, 'card copy comes from lang/en/pricing_plans.php');

        $html = $this->get('/ar/pricing')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'pricing-card featured'), 'the featured card is found by its English name in Arabic too');
        $this->assertStringContainsString('كل مميزات الأساسية، بالإضافة إلى:', $html, 'lead line uses the plan name from the database');
        $this->assertStringContainsString('ابدأ التجربة المجانية', $html);
        $this->assertStringContainsString('كلّمنا', $html);
        $this->assertStringContainsString('>الأكثر طلبًا</div>', $html);
    }

    public function test_arabic_branch_limits_agree_with_the_number(): void
    {
        app()->setLocale('ar');
        $this->assertSame('حتى 4 فروع', trans_choice('pricing.branch_limit_up_to', 4, ['count' => 4]));
        $this->assertSame('حتى 12 فرعًا', trans_choice('pricing.branch_limit_up_to', 12, ['count' => 12]));
        $this->assertSame('مشمول: حتى 6 فروع', trans_choice('pricing.included_with_branch_limit', 6, ['count' => 6]));
        app()->setLocale('en');
        $this->assertSame('Up to 4 branches', trans_choice('pricing.branch_limit_up_to', 4, ['count' => 4]));
    }

    public function test_faq_price_answer_matches_the_pricing_page(): void
    {
        $this->onePlan();

        $this->get('/en/faq')->assertOk()
            ->assertSee('EGP 3,000/month, or EGP 2,500/month billed yearly as EGP 30,000');
        $this->get('/ar/faq')->assertOk()
            ->assertSee('3,000 جنيه في الشهر، أو 2,500 جنيه في الشهر لو دفعت سنوي (30,000 جنيه في السنة)');
    }

    // ---- Upgrade mode ----

    public function test_public_pages_contain_no_upgrade_markup(): void
    {
        foreach (['/en', '/ar', '/en/pricing', '/ar/pricing'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();

            foreach (['js-upgrade-plan-btn', 'upgrade-mode-bar', 'js-upgrade-actions-row', 'current-plan-badge', 'validate-token', 'initUpgradePlanFlow'] as $marker) {
                $this->assertStringNotContainsString($marker, $html, "$path must not render $marker");
            }
            $this->assertMatchesRegularExpression('/<a [^>]*class="[^"]*\bjs-get-started\b/', $html, "$path keeps the sign-up buttons");
        }
    }

    public function test_upgrade_token_renders_upgrade_mode_privately(): void
    {
        config(['app.gymivida_website' => 'https://gymivida.test']);

        foreach (['/en', '/ar/pricing'] as $path) {
            $response = $this->get($path.'?upgrade_token=abc123')->assertOk();
            $html = $response->getContent();

            $this->assertStringContainsString('js-upgrade-plan-btn', $html, $path);
            $this->assertStringContainsString('upgrade-mode-bar', $html, $path);
            $this->assertStringContainsString('/api/v1/subscription/validate-token', $html, $path);
            $this->assertDoesNotMatchRegularExpression('/<a [^>]*class="[^"]*\bjs-get-started\b/', $html, "$path: no sign-up buttons in upgrade mode");
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
            $this->assertSame('noindex, nofollow', $response->headers->get('X-Robots-Tag'));
            $this->assertStringContainsString('/out/gymivida?to=', $html, 'back link carries the attribution hand-off');
        }

        $this->get('/en?upgrade_token=')->assertOk()->assertDontSee('js-upgrade-plan-btn', false);
    }

    // ---- /admin ----

    public function test_admin_paths_are_noindex(): void
    {
        $this->get('/admin')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/admin/does-not-exist')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/en')->assertHeaderMissing('X-Robots-Tag');

        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertDoesNotMatchRegularExpression('#^Disallow: /admin#m', $robots, 'crawlers must be able to read the header');
    }

    // ---- PDF links ----

    public function test_pdf_links_use_the_page_language(): void
    {
        Documentation::query()->delete();
        Documentation::query()->create(['type' => 'registration', 'locale' => 'en', 'file_path' => 'registration-demos/en/x.pdf', 'file_name' => 'Registration']);
        Documentation::query()->create(['type' => 'documentation', 'locale' => 'en', 'file_path' => 'demos/x.pdf', 'file_name' => 'Guide']);
        Faq::forgetPublicCaches();

        // The home page's eight questions carry no PDF, so it isn't checked here.
        foreach (['/ar/faq', '/ar/pricing'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringNotContainsString('locale=en', $html, $path);
            $this->assertStringContainsString('download/documentation/', $html, $path);
        }

        $this->assertStringContainsString('download/documentation/registration?locale=en', $this->get('/en/faq')->getContent());
    }

    // ---- FAQ: 3-step registration ----

    public function test_registration_faq_describes_three_steps_and_optional_logo(): void
    {
        $row = collect(require database_path('data/faqs.php'))->firstWhere('question_en', 'How do I register my gym on Gymivida?');

        $this->assertStringContainsString('in 3 steps:', $row['answer_en']);
        $this->assertStringContainsString("The logo is optional: if you don't upload one, we create a logo from your gym's initials", $row['answer_en']);
        $this->assertStringContainsString('3. More details:', $row['answer_en']);
        $this->assertStringNotContainsString('4.', $row['answer_en']);
        $this->assertStringContainsString('من 3 خطوات:', $row['answer_ar']);
        $this->assertStringContainsString('اللوجو اختياري', $row['answer_ar']);

        foreach (require database_path('data/faqs.php') as $faq) {
            foreach (['answer_en', 'answer_ar', 'question_ar'] as $field) {
                $text = (string) ($faq[$field] ?? '');
                $this->assertDoesNotMatchRegularExpression('/5 steps|5 خطوات|\(required\)|\(إجباري\)|صالة الألعاب الرياضية/u', $text);
                $this->assertDoesNotMatchRegularExpression('/[\x{064B}-\x{0652}]/u', $text, 'Arabic without tashkeel');
            }
        }
    }

    public function test_faq_migration_never_overwrites_a_row_edited_in_filament(): void
    {
        $id = Faq::query()->where('question_en', 'How do I register my gym on Gymivida?')->value('id')
            ?? Faq::query()->forceCreate(['kind' => 'static', 'sort_order' => 2, 'question_en' => 'How do I register my gym on Gymivida?', 'question_ar' => 'س', 'answer_en' => 'x', 'answer_ar' => 'x'])->id;
        Faq::query()->whereKey($id)->update(['answer_en' => 'Edited in Filament']);

        (require database_path('migrations/2026_12_14_100000_registration_faq_three_steps.php'))->up();

        $this->assertSame('Edited in Filament', Faq::query()->whereKey($id)->value('answer_en'));
    }

    public function test_arabic_pages_say_gym_not_sala(): void
    {
        foreach (['/ar', '/ar/faq', '/ar/pricing', '/ar/register', '/ar/demo', '/ar/legal'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringNotContainsString('صالة الألعاب الرياضية', $html, $path);
            $this->assertStringNotContainsString('صالات الألعاب الرياضية', $html, $path);
        }
    }
}
