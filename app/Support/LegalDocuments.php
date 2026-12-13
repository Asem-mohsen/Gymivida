<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Registry and renderer for the public legal documents.
 *
 * Text lives in resources/legal/{slug}.{locale}.md (English and Arabic are kept
 * side by side). When a document's text changes: bump "version" and "updated",
 * record the change in docs/legal/CHANGELOG.md, and keep the previous text in
 * docs/legal/archive/. Company details must match docs/legal/company-details.md.
 *
 * Markdown extras: "## Heading {#anchor}" sets a stable section id, and
 * {support_email}, {legal_email}, {phone} and {route:name} are filled in here.
 */
class LegalDocuments
{
    /** slug => metadata. Order is the order shown in the legal index and footer. */
    public const DOCUMENTS = [
        'terms' => ['route' => 'terms', 'version' => '2.0', 'updated' => '2026-12-02', 'icon' => 'bi-file-earmark-text'],
        'privacy' => ['route' => 'privacy', 'version' => '2.0', 'updated' => '2026-12-02', 'icon' => 'bi-shield-lock'],
        'cookies' => ['route' => 'legal.cookies', 'version' => '1.0', 'updated' => '2026-12-02', 'icon' => 'bi-cookie'],
        'data-processing' => ['route' => 'legal.data_processing', 'version' => '1.0', 'updated' => '2026-12-02', 'icon' => 'bi-diagram-3'],
        'data-retention' => ['route' => 'legal.data_retention', 'version' => '1.0', 'updated' => '2026-12-02', 'icon' => 'bi-archive'],
    ];

    public static function exists(string $slug): bool
    {
        return array_key_exists($slug, self::DOCUMENTS);
    }

    /** @return array{route: string, version: string, updated: string, icon: string} */
    public static function meta(string $slug): array
    {
        return self::DOCUMENTS[$slug];
    }

    public static function url(string $slug, string $locale): string
    {
        return route(self::DOCUMENTS[$slug]['route'], ['locale' => $locale]);
    }

    public static function updatedLabel(string $slug, string $locale): string
    {
        return Carbon::parse(self::DOCUMENTS[$slug]['updated'])->locale($locale)->translatedFormat('j F Y');
    }

    public static function path(string $slug, string $locale): string
    {
        return resource_path("legal/{$slug}.{$locale}.md");
    }

    /**
     * Rendered HTML plus a table of contents built from the "##" headings.
     *
     * @return array{html: string, toc: list<array{id: string, title: string}>}
     */
    public static function render(string $slug, string $locale): array
    {
        $source = file_get_contents(self::path($slug, $locale));

        $source = strtr($source, [
            '{support_email}' => (string) config('app.gymivida_email'),
            '{legal_email}' => (string) config('app.pyraven_email'),
            '{phone}' => (string) config('app.gymivida_phone'),
        ]);
        $source = preg_replace_callback('/\{route:([a-z_.]+)\}/', fn ($m) => route($m[1], ['locale' => $locale]), $source);

        $toc = [];
        $source = preg_replace_callback('/^## (.+?) \{#([a-z0-9-]+)\}[ \t]*$/m', function ($m) use (&$toc) {
            $toc[] = ['id' => $m[2], 'title' => trim($m[1])];

            return '<h2 id="'.$m[2].'">'.e(trim($m[1])).'</h2>';
        }, $source);

        $html = Str::markdown($source, ['allow_unsafe_links' => false]);

        // Wide tables scroll inside their own box on phones instead of widening the page.
        $html = str_replace(['<table>', '</table>'], ['<div class="legal-table"><table>', '</table></div>'], $html);

        return ['html' => $html, 'toc' => $toc];
    }
}
