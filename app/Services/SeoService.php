<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;

/**
 * Per-page SEO metadata for the public marketing pages.
 *
 * Titles and descriptions live in lang/{en,ar}/seo.php; pages select theirs
 * with @section('seo_page', '<key>') and layout/header/head.blade.php renders
 * the tags. Trial length comes from the active plans so the "N-day free trial"
 * wording in search snippets always matches the pricing section.
 */
class SeoService
{
    /** Indexable pages: seo key => [route name, breadcrumb translation key]. */
    public const PAGES = [
        'home' => ['route' => 'home', 'breadcrumb' => null],
        'faq' => ['route' => 'faqs', 'breadcrumb' => 'faq.breadcrumb'],
        'pricing' => ['route' => 'pricing', 'breadcrumb' => 'pricing.breadcrumb'],
        'register' => ['route' => 'registration.show', 'breadcrumb' => 'registration.page_title'],
        'demo' => ['route' => 'demo.show', 'breadcrumb' => 'interactive_demo.cta'],
        'legal' => ['route' => 'legal.index', 'breadcrumb' => 'legal.center_breadcrumb'],
        'terms' => ['route' => 'terms', 'breadcrumb' => 'legal.documents.terms.breadcrumb', 'parent' => 'legal'],
        'privacy' => ['route' => 'privacy', 'breadcrumb' => 'legal.documents.privacy.breadcrumb', 'parent' => 'legal'],
        'cookies' => ['route' => 'legal.cookies', 'breadcrumb' => 'legal.documents.cookies.breadcrumb', 'parent' => 'legal'],
        'data_processing' => ['route' => 'legal.data_processing', 'breadcrumb' => 'legal.documents.data-processing.breadcrumb', 'parent' => 'legal'],
        'data_retention' => ['route' => 'legal.data_retention', 'breadcrumb' => 'legal.documents.data-retention.breadcrumb', 'parent' => 'legal'],
        'compare' => ['route' => 'compare.index', 'breadcrumb' => 'compare.breadcrumb'],
        'compare_spreadsheets' => ['route' => 'compare.spreadsheets', 'breadcrumb' => 'compare.spreadsheets.title', 'parent' => 'compare'],
        'compare_traditional' => ['route' => 'compare.traditional', 'breadcrumb' => 'compare.traditional.title', 'parent' => 'compare'],
        'compare_competitors' => ['route' => 'compare.competitors', 'breadcrumb' => 'compare.competitors.title', 'parent' => 'compare'],
    ];

    public function trialDays(): ?int
    {
        $days = Cache::remember('seo_trial_days', now()->addMinutes((int) config('app.home_page_cache_ttl', 10)), function () {
            try {
                return (int) Product::query()->where('is_active', true)->max('trial_period_days');
            } catch (\Throwable) {
                return 0;
            }
        });

        return $days > 0 ? $days : null;
    }

    /**
     * @return array{title: string, description: string}|null
     */
    public function meta(string $page, ?string $locale = null): ?array
    {
        if (! array_key_exists($page, self::PAGES)) {
            return null;
        }

        $locale ??= app()->getLocale();
        $days = $this->trialDays();
        $suffix = $days === null ? '_no_trial' : '';

        $title = $this->line("seo.$page.title$suffix", "seo.$page.title", $days, $locale);
        $description = $this->line("seo.$page.description$suffix", "seo.$page.description", $days, $locale);

        return ['title' => $title, 'description' => $description];
    }

    /**
     * BreadcrumbList items for a page (Home, then the page itself).
     *
     * @return list<array{name: string, url: string}>
     */
    public function breadcrumbs(string $page, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $config = self::PAGES[$page] ?? null;

        if ($config === null || $config['breadcrumb'] === null) {
            return [];
        }

        $crumbs = [['name' => __('nav.home', [], $locale), 'url' => route('home', ['locale' => $locale])]];

        // Nested pages (e.g. a comparison under /compare) get their parent crumb first
        if (isset($config['parent'], self::PAGES[$config['parent']])) {
            $parent = self::PAGES[$config['parent']];
            $crumbs[] = ['name' => __($parent['breadcrumb'], [], $locale), 'url' => route($parent['route'], ['locale' => $locale])];
        }

        $crumbs[] = ['name' => __($config['breadcrumb'], [], $locale), 'url' => route($config['route'], ['locale' => $locale])];

        return $crumbs;
    }

    /**
     * Extra JSON-LD nodes for a page, beyond Organization/WebSite/WebPage/BreadcrumbList.
     * The /compare hub lists its comparison pages as an ItemList.
     *
     * @return list<array<string, mixed>>
     */
    public function extraSchema(string $page, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        if ($page !== 'compare') {
            return [];
        }

        $items = [];
        foreach (ComparisonService::PAGES as $key => $routeName) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => count($items) + 1,
                'name' => __("compare.cards.$key.title", [], $locale),
                'url' => route($routeName, ['locale' => $locale]),
            ];
        }

        return [[
            '@type' => 'ItemList',
            '@id' => route('compare.index', ['locale' => $locale]).'#comparisons',
            'name' => __('compare.hub.pages_title', [], $locale),
            'itemListElement' => $items,
        ]];
    }

    private function line(string $key, string $fallbackKey, ?int $days, string $locale): string
    {
        $replace = ['days' => (string) $days];
        $line = __($key, $replace, $locale);

        return $line === $key ? __($fallbackKey, $replace, $locale) : $line;
    }
}
