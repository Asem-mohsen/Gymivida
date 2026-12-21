<?php

declare(strict_types=1);

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Flag images in the language switcher (rendered twice by layout/navbar/nav.blade.php:
 * mobile and desktop, 2 flags each). A flag next to a visible language name is alt="";
 * the trigger's flag stands for the current language (only a code "EN" is shown, hidden
 * from screen readers), so it names it in the page's language.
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

    public function test_every_flag_has_the_right_alt_on_every_layout(): void
    {
        $pages = [
            // The home page has the canvas's plain language link instead (HomePageTest)
            'en' => ['/en/pricing', '/en/faq', '/en/compare', '/en/legal/cookies', '/en/demo', '/en/register', '/en/does-not-exist'],
            'ar' => ['/ar/pricing', '/ar/faq', '/ar/compare', '/ar/legal/cookies', '/ar/demo', '/ar/register', '/ar/does-not-exist'],
        ];

        foreach ($pages as $locale => $uris) {
            $other = $locale === 'en' ? 'ar' : 'en';
            foreach ($uris as $uri) {
                $x = $this->xpath($uri);
                $flags = $x->query('//img[contains(@class, "lang-flag")]');
                $this->assertSame(4, $flags->length, "{$uri}: 4 flags");

                foreach ($flags as $img) {
                    /** @var DOMElement $img */
                    $this->assertTrue($img->hasAttribute('alt'), "{$uri}: every flag has an alt");
                    $parent = $img->parentNode;

                    if (str_contains($parent->getAttribute('class'), 'lang-switcher-trigger')) {
                        $this->assertSame(self::NAMES[$locale], $img->getAttribute('alt'), "{$uri}: trigger flag names the current language");
                        $code = $x->query('.//span[contains(@class, "lang-code")]', $parent)->item(0);
                        $this->assertSame('true', $code->getAttribute('aria-hidden'), "{$uri}: the code isn't read twice");
                        $this->assertFalse($parent->hasAttribute('aria-label'), "{$uri}: no aria-label hiding the flag's alt");
                    } else {
                        $this->assertStringContainsString('lang-switcher-option', $parent->getAttribute('class'), $uri);
                        $this->assertSame('', $img->getAttribute('alt'), "{$uri}: flag next to its visible name");
                        $this->assertSame(self::NAMES[$other], trim($x->query('.//span', $parent)->item(0)->textContent), "{$uri}: visible label");
                    }
                }
            }
        }
    }
}
