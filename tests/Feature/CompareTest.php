<?php

namespace Tests\Feature;

use App\Console\Commands\GenerateSitemap;
use App\Enums\ComparisonStatus;
use App\Models\ComparisonRow;
use App\Services\ComparisonService;
use App\Services\SeoService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * /{locale}/compare pages: routes, copy in both languages, honest statuses,
 * CTAs, internal links, structured data and sitemap wiring.
 */
class CompareTest extends TestCase
{
    private const PAGES = [
        'compare' => '/compare',
        'compare_spreadsheets' => '/compare/gymivida-vs-spreadsheets',
        'compare_traditional' => '/compare/gymivida-vs-traditional-gym-management',
        'compare_competitors' => '/compare/gymivida-vs-competitors',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->useMarketingDatabase();
        ComparisonRow::forgetPublicCaches();
    }

    public function test_every_page_renders_in_both_locales_with_correct_direction_and_one_h1(): void
    {
        foreach (['en', 'ar'] as $locale) {
            foreach (self::PAGES as $key => $path) {
                $url = "/$locale$path";
                $html = $this->get($url)->assertOk()->getContent();

                $this->assertMatchesRegularExpression('/<html lang="'.$locale.'" dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"/', $html, $url);
                $this->assertSame(1, substr_count($html, '<h1'), "$url should have one <h1>");
                $this->assertStringContainsString('assets/css/compare.css', $html, $url);

                // no untranslated keys leaked into the page
                $this->assertDoesNotMatchRegularExpression('/\bcompare\.[a-z_]+\.[a-z_.]+/', strip_tags($html), $url);
                $this->assertStringNotContainsString(':days', $html, $url);
            }
        }
    }

    public function test_titles_descriptions_and_canonicals_are_unique_and_self_referencing(): void
    {
        $titles = [];
        $descriptions = [];

        foreach (['en', 'ar'] as $locale) {
            foreach (self::PAGES as $path) {
                $url = url("/$locale$path");
                $html = $this->get("/$locale$path")->getContent();

                $this->assertStringContainsString('<meta name="robots" content="index, follow', $html, $url);
                $this->assertStringContainsString('<link rel="canonical" href="'.$url.'">', $html, $url);
                $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="'.url("/en$path").'">', $html, $url);
                $this->assertStringContainsString('<link rel="alternate" hreflang="ar" href="'.url("/ar$path").'">', $html, $url);

                preg_match('/<title>(.*?)<\/title>/s', $html, $t);
                preg_match('/<meta name="description" content="(.*?)">/s', $html, $d);
                $titles[] = $t[1];
                $descriptions[] = $d[1];
                $this->assertLessThanOrEqual(70, mb_strlen(html_entity_decode($t[1])), "$url title too long");
                $this->assertLessThanOrEqual(170, mb_strlen(html_entity_decode($d[1])), "$url description too long");
            }
        }

        $this->assertSame(count($titles), count(array_unique($titles)));
        $this->assertSame(count($descriptions), count(array_unique($descriptions)));
    }

    public function test_structured_data_has_breadcrumbs_and_hub_item_list(): void
    {
        foreach (['en', 'ar'] as $locale) {
            foreach (self::PAGES as $key => $path) {
                $schema = $this->schema("/$locale$path");
                $byType = collect($schema['@graph'])->keyBy('@type');

                $this->assertTrue($byType->has('WebPage'));
                $crumbs = $byType->get('BreadcrumbList')['itemListElement'] ?? [];
                $this->assertCount($key === 'compare' ? 2 : 3, $crumbs, "$locale$path breadcrumbs");
                $this->assertSame(url("/$locale$path"), end($crumbs)['item']);
                if ($key !== 'compare') {
                    $this->assertSame(url("/$locale/compare"), $crumbs[1]['item']);
                }

                if ($key === 'compare') {
                    $list = $byType->get('ItemList');
                    $this->assertNotNull($list, 'hub lists its comparisons');
                    $this->assertSame(
                        array_map(fn ($p) => url("/$locale$p"), array_slice(array_values(self::PAGES), 1)),
                        array_column($list['itemListElement'], 'url'),
                    );
                } else {
                    $this->assertFalse($byType->has('ItemList'));
                }

                // Never self-awarded ratings or reviews on comparison pages
                $json = json_encode($schema);
                $this->assertStringNotContainsString('AggregateRating', $json);
                $this->assertStringNotContainsString('"Review"', $json);
            }
        }
    }

    public function test_tables_show_every_active_row_with_its_status_label(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $rows = app(ComparisonService::class)->rows($locale);
            $this->assertNotEmpty($rows);

            $html = $this->get("/$locale/compare/gymivida-vs-spreadsheets")->getContent();
            foreach ($rows as $row) {
                $this->assertStringContainsString('id="cmp-'.$row['key'].'"', $html);
                $this->assertStringContainsString(e($row['dimension']), $html);
            }
            $this->assertSame(
                $rows->count(),
                substr_count($html, 'class="cmp-col-gymivida" data-label'),
                'one Gymivida cell per row',
            );

            // competitors page is a question checklist, not a named-vendor matrix
            $html = $this->get("/$locale/compare/gymivida-vs-competitors")->getContent();
            foreach ($rows as $row) {
                $this->assertStringContainsString(e($row['question']), $html);
            }
        }
    }

    public function test_roadmap_items_are_labelled_planned_not_available(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $html = $this->get("/$locale/compare/gymivida-vs-spreadsheets")->getContent();

            foreach (['multi_currency', 'gym_shop', 'community_chats'] as $key) {
                preg_match('/id="cmp-'.$key.'".*?<\/tr>/s', $html, $m);
                $this->assertNotEmpty($m, "$locale $key row");
                preg_match('/class="cmp-col-gymivida" data-label.*?<\/td>/s', $m[0], $cell);
                $this->assertStringContainsString('cmp-status--planned', $cell[0], "$locale $key");
                $this->assertStringNotContainsString('cmp-plans', $cell[0], "$locale $key must not list plans");
            }
        }

        // multi-currency note still says what works today
        preg_match('/id="cmp-multi_currency".*?<\/tr>/s', $this->get('/en/compare')->getContent(), $m);
        $this->assertStringContainsString('cmp-status--planned', $m[0]);
        $this->assertStringContainsString('Egyptian pounds', $this->get('/en/compare/gymivida-vs-spreadsheets')->getContent());
    }

    public function test_every_non_available_gymivida_answer_shows_its_note_on_every_page(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $rows = app(ComparisonService::class)->rows($locale)
                ->filter(fn ($r) => $r['gymivida']['status'] !== ComparisonStatus::Available);
            $this->assertNotEmpty($rows);

            foreach (self::PAGES as $path) {
                $html = $this->get("/$locale$path")->getContent();

                foreach ($rows as $row) {
                    preg_match('/id="cmp-'.$row['key'].'".*?<\/tr>/s', $html, $m);
                    $this->assertNotEmpty($m, "$locale$path {$row['key']}");
                    preg_match('/class="cmp-col-gymivida" data-label.*?<\/td>/s', $m[0], $cell);
                    $this->assertStringContainsString('<p class="cmp-note">'.e($row['gymivida']['note']).'</p>', $cell[0], "$locale$path {$row['key']}");
                }
            }
        }
    }

    public function test_status_changes_in_admin_show_up_immediately(): void
    {
        $this->get('/en/compare')->assertOk(); // warm the cache

        ComparisonRow::where('key', 'multi_currency')->firstOrFail()
            ->update(['gymivida_status' => ComparisonStatus::Available]);

        preg_match('/id="cmp-multi_currency".*?<\/tr>/s', $this->get('/en/compare')->getContent(), $m);
        $this->assertStringContainsString('cmp-status--available', $m[0]);
    }

    public function test_hidden_rows_are_not_rendered(): void
    {
        ComparisonRow::where('key', 'community_features')->update(['is_active' => false]);
        Cache::flush();

        $this->get('/en/compare/gymivida-vs-traditional-gym-management')->assertDontSee('id="cmp-community_features"', false);
    }

    public function test_plan_availability_comes_from_the_pricing_plans(): void
    {
        $html = $this->get('/en/compare/gymivida-vs-spreadsheets')->getContent();

        preg_match('/id="cmp-mobile_applications".*?<\/tr>/s', $html, $m);
        $this->assertStringContainsString('Professional', $m[0]);
        $this->assertStringNotContainsString('>Starter<', $m[0]);

        preg_match('/id="cmp-branch_management".*?<\/tr>/s', $html, $m);
        $this->assertStringContainsString('up to', $m[0]);
    }

    public function test_conversion_ctas_and_internal_links(): void
    {
        foreach (['en', 'ar'] as $locale) {
            foreach (self::PAGES as $key => $path) {
                $html = $this->get("/$locale$path")->getContent();

                $this->assertStringContainsString('href="'.route('registration.show', ['locale' => $locale]).'"', $html);
                $this->assertStringContainsString(e(route('demo.show', ['locale' => $locale, 'source' => 'compare_'.($key === 'compare' ? 'hub' : str_replace('compare_', '', $key))])), $html);
                $this->assertStringContainsString('href="'.route('home', ['locale' => $locale]).'#book-demo"', $html);
                $this->assertStringContainsString(e(__('compare.cta.start_trial', ['days' => app(SeoService::class)->trialDays()], $locale)), $html);

                foreach (self::PAGES as $otherKey => $otherPath) {
                    if ($otherKey !== $key && $otherKey !== 'compare') {
                        $this->assertStringContainsString('href="'.url("/$locale$otherPath").'"', $html, "$path → $otherPath");
                    }
                }
                $this->assertStringContainsString('href="'.url("/$locale/compare").'"', $html, 'nav/breadcrumb link to hub');
            }
        }

        // Site-wide entry points
        $this->get('/en')->assertSee('href="'.url('/en/compare').'"', false);
        $this->get('/ar/faq')->assertSee('href="'.url('/ar/compare').'"', false);
    }

    public function test_every_internal_link_on_compare_pages_resolves(): void
    {
        $checked = [];
        foreach (self::PAGES as $path) {
            preg_match_all('/href="('.preg_quote(url('/'), '/').'\/(?:en|ar)[^"#]*)/', $this->get("/en$path")->getContent(), $m);
            foreach (array_unique($m[1]) as $href) {
                $relative = parse_url($href, PHP_URL_PATH).(($q = parse_url($href, PHP_URL_QUERY)) ? "?$q" : '');
                if (isset($checked[$relative])) {
                    continue;
                }
                $checked[$relative] = true;
                $this->assertContains($this->get(html_entity_decode($relative))->getStatusCode(), [200], $relative);
            }
        }
        $this->assertNotEmpty($checked);
    }

    public function test_home_page_has_a_compare_section_linking_to_every_comparison(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $html = $this->get("/$locale")->assertOk()->getContent();

            preg_match('/<section id="compare".*?<\/section>/s', $html, $m);
            $this->assertNotEmpty($m, "$locale home compare section");
            $this->assertStringContainsString(e(__('homepage.compare.title', [], $locale)), $m[0]);
            // Old shared links (/en#compare-gymivida) still land on the section
            $this->assertStringContainsString('id="compare-gymivida"', $m[0]);

            foreach (self::PAGES as $path) {
                $this->assertStringContainsString('href="'.url("/$locale$path").'"', $m[0], "$locale home → $path");
            }
        }
    }

    public function test_unknown_comparison_and_locale_return_404(): void
    {
        $this->get('/en/compare/gymivida-vs-nothing')->assertNotFound();
        $this->get('/fr/compare')->assertNotFound();
    }

    public function test_sitemap_includes_every_comparison_page(): void
    {
        $pages = (new \ReflectionClassConstant(GenerateSitemap::class, 'PAGES'))->getValue();

        foreach (array_keys(self::PAGES) as $key) {
            $this->assertArrayHasKey($key, $pages);
            $this->assertArrayHasKey($key, SeoService::PAGES);
        }
    }

    private function schema(string $url): array
    {
        preg_match('/<script type="application\/ld\+json">\s*(.*?)\s*<\/script>/s', $this->get($url)->getContent(), $ld);

        return json_decode($ld[1], true, flags: JSON_THROW_ON_ERROR);
    }
}
