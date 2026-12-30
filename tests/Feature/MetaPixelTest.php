<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * B2B Meta Pixel (dataset 1685090403358302) behind META_PIXEL_ENABLED (off by default).
 * The browser half (consent, banner, Lead / CompleteRegistration with the API event_id) runs
 * in tests/js/meta-pixel.test.cjs against the pages rendered here.
 */
class MetaPixelTest extends TestCase
{
    use DatabaseTransactions;

    private const PIXEL_ID = '1685090403358302';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.marketing.ga4_measurement_id' => 'G-X1VS4J5MM1',
            'services.marketing.meta_pixel_enabled' => false,
            'services.marketing.meta_pixel_id' => self::PIXEL_ID,
        ]);
        $this->useMarketingDatabase();
    }

    private function page(string $uri = '/en'): string
    {
        return (string) $this->get($uri)->getContent();
    }

    /** New behaviour is off unless the env turns it on (the env on a server may differ). */
    public function test_new_flags_default_to_off(): void
    {
        $config = (string) file_get_contents(config_path('services.php'));

        $this->assertStringContainsString("'meta_pixel_enabled' => (bool) env('META_PIXEL_ENABLED', false)", $config);
        $this->assertStringContainsString("'attribution_on_submit' => (bool) env('ATTRIBUTION_ON_SUBMIT', false)", $config);
        // gv_at: no secret, no hand-off (AttributionToken / CaptureAttribution ignore it).
        $this->assertStringContainsString("'attribution_link_secret' => env('ATTRIBUTION_LINK_SECRET')", $config);
    }

    public function test_nothing_from_meta_while_the_flag_is_off(): void
    {
        foreach (['/en', '/ar', '/ar/demo', '/en/register', '/en/pricing'] as $uri) {
            $html = $this->page($uri);
            $this->assertStringNotContainsString('connect.facebook.net', $html, $uri);
            $this->assertStringNotContainsString('gvLoadMetaPixel =', $html, $uri);
            $this->assertStringNotContainsString(self::PIXEL_ID, $html, $uri);
        }
    }

    public function test_the_pixel_id_must_be_numeric(): void
    {
        config(['services.marketing.meta_pixel_enabled' => true]);

        foreach (['', 'abc', '1685090403358302x', '<script>', '12 34', '12345'] as $id) {
            config(['services.marketing.meta_pixel_id' => $id]);
            $this->assertStringNotContainsString('connect.facebook.net', $this->page(), "id {$id}");
        }

        config(['services.marketing.meta_pixel_id' => self::PIXEL_ID]);
        $this->assertStringContainsString('connect.facebook.net/en_US/fbevents.js', $this->page());
    }

    public function test_when_on_the_page_loads_it_only_through_the_consent_check(): void
    {
        config(['services.marketing.meta_pixel_enabled' => true]);

        foreach (['/en', '/ar/demo', '/en/register'] as $uri) {
            $html = $this->page($uri);
            $this->assertSame(1, substr_count($html, 'connect.facebook.net'), $uri);
            $this->assertStringContainsString('if (!c || !c.marketing || c.legacy) return;', $html, $uri);
            $this->assertStringContainsString("fbq('set', 'autoConfig', false, \"" . self::PIXEL_ID . '")', $html, $uri);
            // No advanced matching: init gets the ID only, never user data.
            $this->assertStringContainsString("fbq('init', \"" . self::PIXEL_ID . '");', $html, $uri);
            $this->assertDoesNotMatchRegularExpression('/fbq\(\s*[\'"]init[\'"][^)]*,\s*\{/', $html, $uri);
            // No <img>/<noscript> fallback: it would request facebook.com without consent.
            $this->assertStringNotContainsString('facebook.com/tr', $html, $uri);
        }
    }

    /**
     * The site sends no Content-Security-Policy (neither Laravel nor nginx). If one is ever
     * added, it needs https://connect.facebook.net in script-src and https://connect.facebook.net
     * https://www.facebook.com in connect-src while META_PIXEL_ENABLED is on: this test
     * fails as a reminder.
     */
    public function test_no_content_security_policy_to_extend(): void
    {
        config(['services.marketing.meta_pixel_enabled' => true]);
        $response = $this->get('/en');

        $this->assertFalse($response->headers->has('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('Content-Security-Policy-Report-Only'));
    }

    public function test_browser_behaviour(): void
    {
        $node = (new ExecutableFinder())->find('node');
        if ($node === null) {
            $this->markTestSkipped('node is not installed');
        }

        $off = tempnam(sys_get_temp_dir(), 'gv-pixel-off');
        file_put_contents($off, $this->page('/en/demo'));
        config(['services.marketing.meta_pixel_enabled' => true]);
        $on = tempnam(sys_get_temp_dir(), 'gv-pixel-on');
        file_put_contents($on, $this->page('/en/demo'));

        try {
            $process = new Process(
                [$node, '--test', '--test-reporter=tap', base_path('tests/js/meta-pixel.test.cjs')],
                null,
                ['GV_PAGE_PIXEL_ON' => $on, 'GV_PAGE_PIXEL_OFF' => $off],
            );
            $process->run();

            $output = $process->getOutput() . $process->getErrorOutput();
            $this->assertTrue($process->isSuccessful(), $output);
            $this->assertMatchesRegularExpression('/# pass [1-9]\d*/', $output);
            $this->assertMatchesRegularExpression('/# skipped 0/', $output);
        } finally {
            @unlink($on);
            @unlink($off);
        }
    }
}
