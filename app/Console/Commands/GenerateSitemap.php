<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';
    protected $description = 'Generate sitemap.xml for all gyms and their content';

    public function handle()
    {
        $domain = config('app.url');
        $path = public_path('sitemap.xml');
        $supportedLocales = ['en', 'ar'];

        $sitemap = Sitemap::create();

        // Routes that should be included in sitemap
        $routes = [
            'home' => ['priority' => 1.0, 'changeFrequency' => Url::CHANGE_FREQUENCY_DAILY],
            'registration.show' => ['priority' => 0.9, 'changeFrequency' => Url::CHANGE_FREQUENCY_WEEKLY],
            'privacy' => ['priority' => 0.6, 'changeFrequency' => Url::CHANGE_FREQUENCY_MONTHLY],
            'terms' => ['priority' => 0.6, 'changeFrequency' => Url::CHANGE_FREQUENCY_MONTHLY],
            'faqs' => ['priority' => 0.6, 'changeFrequency' => Url::CHANGE_FREQUENCY_MONTHLY],
        ];

        // Add routes for each locale
        foreach ($supportedLocales as $locale) {
            foreach ($routes as $routeName => $config) {
                try {
                    $url = route($routeName, ['locale' => $locale]);
                    $tag = Url::create($url)
                        ->setPriority($config['priority'])
                        ->setChangeFrequency($config['changeFrequency'])
                        ->setLastModificationDate(now());

                    // hreflang alternates so search engines pair the en/ar versions
                    foreach ($supportedLocales as $alternateLocale) {
                        $tag->addAlternate(route($routeName, ['locale' => $alternateLocale]), $alternateLocale);
                    }
                    $tag->addAlternate(route($routeName, ['locale' => 'en']), 'x-default');

                    $sitemap->add($tag);
                } catch (\Exception $e) {
                    // Route might not exist, skip it
                    continue;
                }
            }
        }

        $sitemap->writeToFile($path);

        $this->info("Sitemap generated successfully: {$path}");
        $this->info("Included " . count($sitemap->getTags()) . " URLs");
        return 0;
    }
}
