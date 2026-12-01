<?php

namespace App\Console\Commands;

use App\Models\ComparisonRow;
use App\Models\Faq;
use App\Models\Product;
use App\Models\Service;
use App\Services\SeoService;
use App\Support\Localization;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';

    protected $description = 'Generate public/sitemap.xml for the indexable marketing pages (en + ar, with hreflang)';

    /**
     * Sitemap settings per indexable page (keys match SeoService::PAGES).
     * "views"/"lang" feed <lastmod>; "content" adds DB tables shown on the page.
     */
    private const PAGES = [
        'home' => ['priority' => 1.0, 'freq' => Url::CHANGE_FREQUENCY_WEEKLY, 'views' => ['index'], 'lang' => ['hero', 'about', 'services', 'why_us', 'pricing', 'system', 'demo', 'contact', 'faq'], 'content' => [Product::class, Service::class, Faq::class]],
        'register' => ['priority' => 0.9, 'freq' => Url::CHANGE_FREQUENCY_MONTHLY, 'views' => ['registration/form'], 'lang' => ['registration'], 'content' => [Product::class]],
        'demo' => ['priority' => 0.8, 'freq' => Url::CHANGE_FREQUENCY_MONTHLY, 'views' => ['demo/show'], 'lang' => ['interactive_demo'], 'content' => []],
        'faq' => ['priority' => 0.7, 'freq' => Url::CHANGE_FREQUENCY_MONTHLY, 'views' => ['faqs'], 'lang' => ['faq'], 'content' => [Faq::class, Product::class]],
        'compare' => ['priority' => 0.7, 'freq' => Url::CHANGE_FREQUENCY_MONTHLY, 'views' => ['compare/index', 'compare/partials/table'], 'lang' => ['compare'], 'content' => [ComparisonRow::class, Product::class]],
        'compare_spreadsheets' => ['priority' => 0.6, 'freq' => Url::CHANGE_FREQUENCY_MONTHLY, 'views' => ['compare/spreadsheets', 'compare/partials/table'], 'lang' => ['compare'], 'content' => [ComparisonRow::class, Product::class]],
        'compare_traditional' => ['priority' => 0.6, 'freq' => Url::CHANGE_FREQUENCY_MONTHLY, 'views' => ['compare/traditional', 'compare/partials/table'], 'lang' => ['compare'], 'content' => [ComparisonRow::class, Product::class]],
        'compare_competitors' => ['priority' => 0.6, 'freq' => Url::CHANGE_FREQUENCY_MONTHLY, 'views' => ['compare/competitors', 'compare/partials/table'], 'lang' => ['compare'], 'content' => [ComparisonRow::class, Product::class]],
        'privacy' => ['priority' => 0.3, 'freq' => Url::CHANGE_FREQUENCY_YEARLY, 'views' => ['privacy'], 'lang' => ['privacy'], 'content' => []],
        'terms' => ['priority' => 0.3, 'freq' => Url::CHANGE_FREQUENCY_YEARLY, 'views' => ['terms'], 'lang' => ['terms'], 'content' => []],
    ];

    public function handle(Localization $localization): int
    {
        $path = public_path('sitemap.xml');
        $locales = $localization->getSupportedLocales();
        $sitemap = Sitemap::create();

        foreach (self::PAGES as $page => $config) {
            $routeName = SeoService::PAGES[$page]['route'];

            foreach ($locales as $locale) {
                $tag = Url::create(route($routeName, ['locale' => $locale]))
                    ->setPriority($config['priority'])
                    ->setChangeFrequency($config['freq'])
                    ->setLastModificationDate($this->lastModified($config, $locale));

                // hreflang alternates so search engines pair the en/ar versions
                foreach ($locales as $alternate) {
                    $tag->addAlternate(route($routeName, ['locale' => $alternate]), $alternate);
                }
                $tag->addAlternate(route($routeName, ['locale' => 'en']), 'x-default');

                $sitemap->add($tag);
            }
        }

        $sitemap->writeToFile($path);

        $this->info("Sitemap generated successfully: {$path}");
        $this->info('Included '.count($sitemap->getTags()).' URLs');

        return self::SUCCESS;
    }

    /**
     * Latest change of the page's template, its copy in this locale, the shared
     * layout, and any database content it renders.
     */
    private function lastModified(array $config, string $locale): Carbon
    {
        $files = [resource_path('views/layout/header/head.blade.php'), lang_path("$locale/seo.php")];
        foreach ($config['views'] as $view) {
            $files[] = resource_path("views/$view.blade.php");
        }
        foreach ($config['lang'] as $file) {
            $files[] = lang_path("$locale/$file.php");
        }

        $timestamps = array_map(fn (string $f) => is_file($f) ? filemtime($f) : 0, $files);

        foreach ($config['content'] as $model) {
            try {
                $updated = $model::query()->max('updated_at');
                $timestamps[] = $updated ? Carbon::parse($updated)->getTimestamp() : 0;
            } catch (\Throwable) {
                // table missing (e.g. fresh install) – ignore
            }
        }

        return Carbon::createFromTimestamp(max($timestamps) ?: time());
    }
}
