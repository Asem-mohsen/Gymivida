<?php

declare(strict_types=1);

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * The header's language link (layout/navbar/nav.blade.php) is the same on every page: the other
 * language's name, pointing at the same page in that language with the query string kept, and no
 * flag dropdown. The home page is covered by HomePageTest.
 */
class LanguageSwitcherTest extends TestCase
{
    use DatabaseTransactions;

    private const NAMES = ['en' => 'English', 'ar' => 'العربية'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->useMarketingDatabase();
    }

    private function xpath(string $uri): DOMXPath
    {
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>' . $this->get($uri)->getContent());
        libxml_clear_errors();

        return new DOMXPath($doc);
    }

    public function test_every_page_has_the_language_link_and_no_flags(): void
    {
        $paths = ['pricing', 'faq', 'compare', 'legal/cookies', 'demo', 'register', 'does-not-exist'];

        foreach (['en' => 'ar', 'ar' => 'en'] as $locale => $other) {
            foreach ($paths as $path) {
                $uri = "/{$locale}/{$path}";
                $x = $this->xpath("{$uri}?utm_source=test");

                $lang = $x->query('//header//a[contains(@class, "hp-header__lang")]');
                $this->assertSame(1, $lang->length, "{$uri}: one language link");
                /** @var DOMElement $link */
                $link = $lang->item(0);
                $this->assertSame(self::NAMES[$other], trim($link->textContent), "{$uri}: other language's name");
                $this->assertSame($other, $link->getAttribute('lang'), $uri);
                $this->assertSame(url("/{$other}/{$path}") . '?utm_source=test', $link->getAttribute('href'), "{$uri}: same page, query kept");
                $this->assertSame(0, $x->query('//img[contains(@class, "lang-flag")]')->length, "{$uri}: no flag dropdown");
            }
        }
    }

    public function test_other_pages_use_the_home_header_and_footer(): void
    {
        $x = $this->xpath('/en/pricing');

        $this->assertSame(1, $x->query('//header[contains(@class, "hp-header")]')->length, 'home header');
        $this->assertSame(1, $x->query('//footer[contains(@class, "hp-footer")]')->length, 'home footer');
        $this->assertSame(1, $x->query('//link[contains(@href, "assets/css/site-chrome.css")]')->length, 'shared header/footer styles');
        $this->assertSame(0, $x->query('//link[contains(@href, "assets/css/home.css")]')->length, 'home page styles stay on the home page');

        // Section links go to the home page; Pricing, Compare and FAQ open their own pages
        $this->assertSame(1, $x->query('//header//a[@href="' . url('/en') . '#product"]')->length, 'Product');
        $this->assertSame(1, $x->query('//header//a[@href="' . url('/en') . '#contact"]')->length, 'Contact');
        $pricing = $x->query('//header//a[@href="' . url('/en/pricing') . '"]')->item(0);
        $this->assertSame('page', $pricing->getAttribute('aria-current'), 'current page marked');
        $this->assertSame(1, $x->query('//header//a[@href="' . url('/en/compare') . '"]')->length, 'Compare');
        $this->assertSame(1, $x->query('//header//a[@href="' . url('/en/faq') . '"]')->length, 'FAQ');
    }
}
