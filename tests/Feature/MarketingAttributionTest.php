<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\Marketing\AttributionToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Attribution, consent, GA4 and Meta Pixel (acceptance tests 1-7, 10 and 11 of the
 * external-site workstream; 8 and 9 also need Tag Assistant on staging).
 */
class MarketingAttributionTest extends TestCase
{
    use DatabaseTransactions;

    private const SECRET = 'test-attribution-secret';
    private const EVENT_ID = '3f1c2b1e-4a7d-4c3e-9b2a-1d2e3f4a5b6c';
    private const TOKEN = 'abcdefabcdefabcdefabcdefabcdefabcdefabcdefabcdefabcdefabcdefabcd';
    private const CAMPAIGN_URL = '/ar/demo?utm_source=facebook&utm_medium=paid_social&utm_campaign=202701_b2b_demo_newcairo&utm_content=r07_trial60_ar';

    private const ESSENTIAL = '{"v":1,"analytics":false,"marketing":false,"ts":1}';
    private const ANALYTICS = '{"v":1,"analytics":true,"marketing":false,"ts":1}';
    private const MARKETING = '{"v":1,"analytics":true,"marketing":true,"ts":1}';

    /** The browser's cookies, carried from one request to the next. */
    private array $jar = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'https://gymivida.pyraven.com',
            'app.gymivida_website' => 'https://gymivida.test',
            'app.affiliate_url' => 'https://gymivida.test/{locale}/affiliate',
            'services.gym_platform.url' => 'https://gym-platform.test',
            'services.gym_platform.api_key' => 'test-key',
            'services.gym_platform.demo.url' => null,
            'services.gym_platform.demo.api_key' => null,
            'services.marketing.ga4_measurement_id' => 'G-X1VS4J5MM1',
            'services.marketing.ga4_legacy_measurement_id' => 'G-PFHL9QBPBY',
            'services.marketing.ga4_legacy_until' => now()->addDays(30)->format('Y-m-d'),
            'services.marketing.attribution_link_secret' => self::SECRET,
            'services.marketing.meta_pixel_enabled' => false,
            'services.marketing.meta_pixel_id' => '1685090403358302',
        ]);
        $this->useMarketingDatabase();
        $this->fakePlatform();
    }

    private function fakePlatform(int $demoStatus = 201): void
    {
        Http::fake([
            'gym-platform.test/api/v1/demo-sessions/options' => Http::response(['success' => true, 'data' => [
                'countries' => [['code' => 'EG', 'name' => ['en' => 'Egypt', 'ar' => 'مصر'], 'currency' => 'EGP']],
                'trial_days' => 60,
                'session_hours' => 24,
            ]]),
            'gym-platform.test/api/v1/demo-sessions' => $demoStatus === 201
                ? Http::response([
                    'success' => true,
                    'data' => ['demo_ref' => '9f0c2b1e-4a7d-4c3e-9b2a-1d2e3f4a5b6c', 'launch_url' => 'https://gym-platform.test/demo/launch/x'],
                    'analytics' => ['events' => [['name' => 'demo_started', 'event_id' => self::EVENT_ID]]],
                ], 201)
                : Http::response(['success' => false, 'message' => 'Server error'], $demoStatus),
            'gym-platform.test/api/v1/gym-registrations/options' => Http::response(['success' => true, 'data' => [
                'heard_about' => [
                    'question' => ['en' => 'How did you hear about Gymivida?', 'ar' => 'كيف عرفت عن جيميفيدا؟'],
                    'options' => [
                        ['value' => 'instagram', 'label' => ['en' => 'Instagram', 'ar' => 'إنستغرام'], 'has_details' => false],
                        ['value' => 'other', 'label' => ['en' => 'Other', 'ar' => 'أخرى'], 'has_details' => true],
                    ],
                    'other_label' => ['en' => 'Tell us where', 'ar' => 'أخبرنا أين'],
                    'other_max_length' => 120,
                    'required' => false,
                ],
            ]]),
            'gym-platform.test/api/v1/gym-registrations' => Http::response(['success' => true, 'data' => [
                'reference' => self::TOKEN, 'status' => 'draft', 'current_step' => 1, 'can_edit' => true,
            ]], 201),
            'gym-platform.test/api/v1/gym-registrations/' . self::TOKEN . '/submit-step' => Http::response(['success' => true, 'data' => ['next_step' => 2]]),
            'gym-platform.test/api/v1/gym-registrations/' . self::TOKEN . '/save-draft' => Http::response(['success' => true, 'data' => ['saved' => true]]),
            'gym-platform.test/api/v1/gym-registrations/' . self::TOKEN . '/submit' => Http::response([
                'success' => true,
                'data' => ['status' => 'submitted'],
                'analytics' => ['events' => [['name' => 'gym_registration_submitted', 'event_id' => self::EVENT_ID]]],
            ]),
        ]);
    }

    // ---- Browser helpers ----

    private function browse(string $method, string $uri, array $data = [], array $headers = []): TestResponse
    {
        $this->unencryptedCookies = $this->jar;
        $this->defaultHeaders = [];
        // json() only sends cookies with credentials, as a same-origin fetch() does.
        $response = $this->withCredentials()->withHeaders($headers)->json($method, $uri, $data);

        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->isCleared()) {
                unset($this->jar[$cookie->getName()]);
            } else {
                $this->jar[$cookie->getName()] = $cookie->getValue();
            }
        }

        return $response;
    }

    /** Page view, as a browser sends it (not JSON). */
    private function visit(string $uri, ?string $referer = null): TestResponse
    {
        $this->unencryptedCookies = $this->jar;
        $this->defaultHeaders = [];
        $response = $this->withHeaders(array_filter(['Referer' => $referer]))->get($uri);
        foreach ($response->headers->getCookies() as $cookie) {
            $this->jar[$cookie->getName()] = $cookie->getValue();
        }

        return $response;
    }

    /** What the cookie banner / GA / Meta write in the browser. */
    private function browserCookies(array $cookies): void
    {
        $this->jar = array_merge($this->jar, $cookies);
    }

    private function gvAttr(): ?array
    {
        return isset($this->jar['gv_attr']) ? json_decode($this->jar['gv_attr'], true) : null;
    }

    private function createDemo(): TestResponse
    {
        return $this->browse('POST', '/ar/demo', ['gym_name' => 'Iron Temple', 'visitor_name' => 'Rania Haddad', 'country' => 'EG']);
    }

    private function sentTo(string $suffix): ClientRequest
    {
        $found = null;
        Http::assertSent(function (ClientRequest $r) use ($suffix, &$found) {
            if ($r->method() === 'POST' && str_ends_with($r->url(), $suffix)) {
                $found = $r;
            }

            return true;
        });
        $this->assertNotNull($found, "No request to {$suffix}");

        return $found;
    }

    // ---- 1. Campaign landing → demo request carries the first touch ----

    public function test_1_campaign_landing_is_sent_with_the_demo(): void
    {
        $this->visit(self::CAMPAIGN_URL, 'https://m.facebook.com/')->assertOk();

        $this->assertSame('facebook', $this->gvAttr()['first_touch']['source']);

        $this->createDemo()->assertOk()
            ->assertJsonPath('analytics.events.0.event_id', self::EVENT_ID);

        $body = $this->sentTo('/api/v1/demo-sessions')->data();
        $ft = $body['attribution']['first_touch'];
        $this->assertSame(['facebook', 'paid_social', '202701_b2b_demo_newcairo', 'r07_trial60_ar'], [$ft['source'], $ft['medium'], $ft['campaign'], $ft['content']]);
        $this->assertSame('/ar/demo', $ft['landing_page']);
        $this->assertSame('https://m.facebook.com', $ft['referrer']);
        $this->assertSame(['analytics' => false, 'ads' => false], $body['consent']);
    }

    public function test_gv_attr_cookie_attributes(): void
    {
        $cookie = collect($this->visit(self::CAMPAIGN_URL)->headers->getCookies())->first(fn ($c) => $c->getName() === 'gv_attr');

        $this->assertNotNull($cookie);
        $this->assertSame('/', $cookie->getPath());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertEqualsWithDelta(now()->addDays(90)->getTimestamp(), $cookie->getExpiresTime(), 5);
        $this->assertStringNotContainsString('eyJ', $cookie->getValue(), 'stored as JSON, not Laravel-encrypted');
    }

    // ---- 2. "Essential only": no click IDs or browser IDs ----

    public function test_2_essential_only_sends_no_click_or_browser_ids(): void
    {
        $this->browserCookies(['gv_consent' => self::ESSENTIAL, '_ga' => 'GA1.1.1234567890.1704362400', '_fbp' => 'fb.1.1704362400000.123456789']);
        $this->visit(self::CAMPAIGN_URL . '&gclid=TEST&fbclid=IwAR1');

        $this->assertNull($this->gvAttr()['first_touch']['gclid']);
        $this->createDemo()->assertOk();

        $body = $this->sentTo('/api/v1/demo-sessions')->data();
        $json = json_encode($body);
        foreach (['gclid":"', 'fbclid":"', 'fbp', 'ga_client_id', 'TEST', 'IwAR1'] as $needle) {
            $this->assertStringNotContainsString($needle, $json);
        }
        $this->assertSame(['analytics' => false, 'ads' => false], $body['consent']);
    }

    // ---- 3. Click ID + "Analytics + marketing" ----

    public function test_3_click_id_waits_in_the_session_until_marketing_consent(): void
    {
        $this->visit(self::CAMPAIGN_URL . '&gclid=TEST');
        $this->assertNull($this->gvAttr()['first_touch']['gclid'], 'not stored before consent');

        // Banner: "Analytics + marketing"; gtag then sets its cookies.
        $this->browserCookies([
            'gv_consent' => self::MARKETING,
            '_ga' => 'GA1.1.1234567890.1704362400',
            '_ga_X1VS4J5MM1' => 'GS2.1.s1704362400$o1$g1$t1704362500$j0$l0$h0',
            '_fbp' => 'fb.1.1704362400000.123456789',
        ]);
        $this->createDemo()->assertOk();

        $attribution = $this->sentTo('/api/v1/demo-sessions')->data()['attribution'];
        $this->assertSame('TEST', $attribution['first_touch']['gclid']);
        $this->assertSame('TEST', $attribution['last_touch']['gclid']);
        $this->assertSame('1234567890.1704362400', $attribution['ga_client_id']);
        $this->assertSame('1704362400', $attribution['ga_session_id']);
        $this->assertSame('fb.1.1704362400000.123456789', $attribution['fbp']);
        $this->assertSame('TEST', $this->gvAttr()['first_touch']['gclid'], 'now stored in gv_attr');
    }

    public function test_click_id_is_stored_directly_with_consent_and_old_ga_session_format(): void
    {
        $this->browserCookies(['gv_consent' => self::MARKETING, '_ga' => 'GA1.1.1.2', '_ga_X1VS4J5MM1' => 'GS1.1.1704362400.1.1.1704362500.0.0.0']);
        $this->visit(self::CAMPAIGN_URL . '&gclid=TEST');

        $this->assertSame('TEST', $this->gvAttr()['first_touch']['gclid']);
        $this->createDemo();
        $this->assertSame('1704362400', $this->sentTo('/api/v1/demo-sessions')->data()['attribution']['ga_session_id']);
    }

    public function test_refusing_marketing_discards_pending_click_ids(): void
    {
        $this->visit(self::CAMPAIGN_URL . '&gclid=TEST');
        $this->browserCookies(['gv_consent' => self::ANALYTICS]);
        $this->visit('/ar');

        // Later accepts marketing: the discarded click ID doesn't come back.
        $this->browserCookies(['gv_consent' => self::MARKETING]);
        $this->createDemo();

        $this->assertStringNotContainsString('TEST', json_encode($this->sentTo('/api/v1/demo-sessions')->data()));
    }

    public function test_withdrawing_marketing_removes_stored_click_ids(): void
    {
        $this->browserCookies(['gv_consent' => self::MARKETING]);
        $this->visit(self::CAMPAIGN_URL . '&gclid=TEST');
        $this->assertSame('TEST', $this->gvAttr()['first_touch']['gclid']);

        $this->browserCookies(['gv_consent' => self::ESSENTIAL]);
        $this->visit('/ar');

        $this->assertNull($this->gvAttr()['first_touch']['gclid']);
        $this->assertSame('facebook', $this->gvAttr()['first_touch']['source'], 'UTMs stay');
    }

    public function test_old_granted_cookie_counts_as_analytics_only(): void
    {
        $this->browserCookies(['gv_consent' => 'granted', '_ga' => 'GA1.1.1.2', '_fbp' => 'fb.1.1704362400000.1']);
        $this->visit(self::CAMPAIGN_URL);
        $this->createDemo();

        $body = $this->sentTo('/api/v1/demo-sessions')->data();
        $this->assertSame(['analytics' => true, 'ads' => false], $body['consent']);
        $this->assertSame('1.2', $body['attribution']['ga_client_id']);
        $this->assertArrayNotHasKey('fbp', $body['attribution']);
    }

    // ---- 4 and 5. First / last touch through registration ----

    public function test_4_campaign_a_then_campaign_b_two_days_later(): void
    {
        $this->visit('/en?utm_source=google&utm_medium=cpc&utm_campaign=a');
        $this->travel(2)->days();
        $this->visit('/en?utm_source=facebook&utm_medium=paid_social&utm_campaign=b');
        $this->browse('POST', '/api/v1/registration/start', ['external_plan_id' => '1', 'billing_cycle' => 'monthly'])->assertOk();

        $attribution = $this->sentTo('/api/v1/gym-registrations')->data()['attribution'];
        $this->assertSame('a', $attribution['first_touch']['campaign']);
        $this->assertSame('b', $attribution['last_touch']['campaign']);
    }

    public function test_5_browsing_and_language_switches_keep_the_campaign(): void
    {
        $this->visit('/en?utm_source=facebook&utm_medium=paid_social&utm_campaign=c1');
        $this->visit('/ar', 'https://gymivida.pyraven.com/en?utm_source=facebook');
        $this->visit('/en/compare', 'https://gymivida.pyraven.com/ar');
        $this->visit('/en/register', 'https://gymivida.pyraven.com/en/compare')->assertOk();
        $this->visit('/en'); // direct
        $this->browse('POST', '/api/v1/registration/start', ['external_plan_id' => '1']);

        $this->assertSame('c1', $this->sentTo('/api/v1/gym-registrations')->data()['attribution']['last_touch']['campaign']);
    }

    public function test_attribution_goes_with_every_submit_step(): void
    {
        $this->visit(self::CAMPAIGN_URL);
        $this->browse('POST', '/api/v1/registration/start', ['external_plan_id' => '1']);
        $this->browse('POST', '/api/v1/registration/step', $this->step1())->assertOk();

        $this->assertSame('facebook', $this->sentTo('/submit-step')->data()['attribution']['first_touch']['source']);
    }

    // ---- Recheck: a UTM-tagged visit reaches every registration call ----

    /**
     * The automated half of the "?utm_source=test&utm_campaign=recheck" check. The manual half
     * (the row in the Gymivida admin's Acquisition section on staging) is in
     * docs/analytics/attribution-recheck.md.
     */
    public function test_recheck_utm_visit_reaches_every_registration_call(): void
    {
        $this->browserCookies(['gv_consent' => self::MARKETING, '_ga' => 'GA1.1.111.222']);
        $this->visit('/en?utm_source=test&utm_campaign=recheck&gclid=RECHECK1', 'https://www.google.com/')->assertOk();
        $this->visit('/en/pricing');
        $this->visit('/en/register');

        $this->browse('POST', '/api/v1/registration/start', ['external_plan_id' => '1'])->assertOk();
        $this->browse('POST', '/api/v1/registration/draft', $this->step1())->assertOk();
        $this->browse('POST', '/api/v1/registration/step', $this->step1())->assertOk();

        foreach (['/api/v1/gym-registrations', '/save-draft', '/submit-step'] as $call) {
            $body = $this->sentTo($call)->data();
            $first = $body['attribution']['first_touch'];
            $this->assertSame(['test', 'recheck'], [$first['source'], $first['campaign']], $call);
            $this->assertSame('/en', $first['landing_page'], $call);
            $this->assertSame('https://www.google.com', $first['referrer'], $call);
            $this->assertSame('RECHECK1', $first['gclid'], "{$call}: click ID with marketing consent");
            $this->assertSame('111.222', $body['attribution']['ga_client_id'], $call);
            $this->assertSame(['analytics' => true, 'ads' => true], $body['consent'], $call);
        }

    }

    public function test_recheck_without_marketing_consent_sends_utms_but_no_click_ids(): void
    {
        $this->browserCookies(['gv_consent' => self::ESSENTIAL]);
        $this->visit('/ar?utm_source=test&utm_campaign=recheck&fbclid=RECHECK2')->assertOk();
        $this->browse('POST', '/api/v1/registration/start', ['external_plan_id' => '1'])->assertOk();
        $this->browse('POST', '/api/v1/registration/draft', $this->step1())->assertOk();

        foreach (['/api/v1/gym-registrations', '/save-draft'] as $call) {
            $body = $this->sentTo($call)->data();
            $this->assertSame('recheck', $body['attribution']['first_touch']['campaign'], $call);
            $this->assertNull($body['attribution']['first_touch']['fbclid'] ?? null, $call);
            $this->assertArrayNotHasKey('ga_client_id', $body['attribution'], $call);
            $this->assertSame(['analytics' => false, 'ads' => false], $body['consent'], $call);
        }
    }

    // ---- 6. How did you hear about Gymivida? (asked on the last step, "More details") ----

    private function finalSubmit(array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->browse('POST', '/api/v1/registration/submit', array_merge(['confirm' => 1], $extra));
    }

    private function step1(array $extra = []): array
    {
        return array_merge([
            'step' => 1, 'owner_name' => 'Owner', 'owner_email' => 'owner@example.com',
            'owner_phone' => '01000000000', 'owner_gender' => 'female',
        ], $extra);
    }

    public function test_6_heard_about_is_saved_on_the_draft_before_the_final_submit(): void
    {
        $this->browse('POST', '/api/v1/registration/start', ['external_plan_id' => '1']);

        $this->finalSubmit(['gym_type' => 'mixed', 'heard_about' => 'other', 'heard_about_other' => ' A friend at the gym '])->assertOk();
        $draft = $this->sentTo('/save-draft')->data();
        $this->assertSame('other', $draft['heard_about']);
        $this->assertSame('A friend at the gym', $draft['heard_about_other']);

        // The platform's /submit takes only the step-3 fields.
        $submit = $this->sentTo('/submit')->data();
        $this->assertSame('mixed', $submit['gym_type']);
        $this->assertArrayNotHasKey('heard_about', $submit);
        $this->assertArrayNotHasKey('heard_about_other', $submit);
    }

    public function test_6_heard_about_other_is_sent_only_with_other(): void
    {
        $this->browse('POST', '/api/v1/registration/start', ['external_plan_id' => '1']);

        // Switched to Instagram: the old text box value isn't sent.
        $this->finalSubmit(['heard_about' => 'instagram', 'heard_about_other' => 'A friend at the gym'])->assertOk();
        $sent = $this->sentTo('/save-draft')->data();
        $this->assertSame('instagram', $sent['heard_about']);
        $this->assertArrayNotHasKey('heard_about_other', $sent);
    }

    public function test_heard_about_is_optional_and_validated(): void
    {
        $this->browse('POST', '/api/v1/registration/start', ['external_plan_id' => '1']);

        $this->finalSubmit(['heard_about' => 'billboard'])->assertStatus(422);
        $this->finalSubmit(['heard_about' => 'other', 'heard_about_other' => str_repeat('x', 121)])->assertStatus(422);

        // Unanswered: nothing extra is saved, the registration still goes through.
        $this->finalSubmit()->assertOk();
        Http::assertNotSent(fn (ClientRequest $r) => str_ends_with($r->url(), '/save-draft'));
    }

    public function test_heard_about_renders_from_the_endpoint_in_the_page_locale(): void
    {
        $this->visit('/ar/register')->assertOk()
            ->assertSee('كيف عرفت عن جيميفيدا؟')
            ->assertSee('<option value="instagram"', false)
            ->assertSee('إنستغرام')
            ->assertSee('name="heard_about_other"', false);
    }

    public function test_registration_page_works_without_the_options_endpoint(): void
    {
        // setUp's fakes would answer first: start from a clean factory where the platform is down.
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['*' => Http::response([], 500)]);

        $this->visit('/en/register')->assertOk()->assertDontSee('name="heard_about"', false);
    }

    // ---- 7. Banner and Consent Mode ----

    public function test_7_banner_choices_and_consent_mode_before_config(): void
    {
        $html = $this->visit('/en')->assertOk()->getContent();

        foreach (['essential', 'analytics', 'marketing'] as $choice) {
            $this->assertStringContainsString('data-cookie-choice="' . $choice . '"', $html);
        }
        $this->assertStringContainsString('data-cookie-settings', $html, 'footer link to change the choice');

        $default = strpos($html, "gtag('consent', 'default'");
        $this->assertNotFalse($default);
        $defaults = substr($html, $default, 220);
        foreach (['analytics_storage', 'ad_storage', 'ad_user_data', 'ad_personalization'] as $signal) {
            $this->assertMatchesRegularExpression("/{$signal}: 'denied'/", $defaults);
        }
        $this->assertStringContainsString('wait_for_update: 500', $defaults);
        $this->assertLessThan(strpos($html, "gtag('config'"), $default, 'defaults before any config');
        $this->assertLessThan(strpos($html, "gtag('config'"), strpos($html, "gtag('consent', 'update'"));
    }

    // ---- 8. GA4 tags (Tag Assistant on staging covers the rest) ----

    public function test_8_both_properties_configured_once_during_the_overlap(): void
    {
        $html = $this->visit('/en')->getContent();

        $this->assertSame(1, substr_count($html, "gtag('config', \"G-X1VS4J5MM1\""));
        $this->assertSame(1, substr_count($html, "gtag('config', \"G-PFHL9QBPBY\""));
        $this->assertStringContainsString('linker: { domains: ["gymivida.test","gymivida.pyraven.com"] }', $html);
        $this->assertStringContainsString('window.gvTagConfig = { ga4: "G-X1VS4J5MM1", legacy: "G-PFHL9QBPBY"', $html);
    }

    public function test_legacy_property_is_dropped_after_the_overlap(): void
    {
        config(['services.marketing.ga4_legacy_until' => now()->subDay()->format('Y-m-d')]);
        $html = $this->visit('/en')->getContent();

        $this->assertStringNotContainsString('G-PFHL9QBPBY', $html);
        $this->assertStringContainsString('legacy: null', $html);
    }

    public function test_legacy_until_date_is_inclusive(): void
    {
        config(['services.marketing.ga4_legacy_until' => now()->format('Y-m-d')]);
        $this->assertSame('G-PFHL9QBPBY', \App\Support\Marketing\TagConfig::legacyGa4Id());

        config(['services.marketing.ga4_legacy_until' => 'not-a-date']);
        $this->assertNull(\App\Support\Marketing\TagConfig::legacyGa4Id());
    }

    public function test_no_tags_without_measurement_ids(): void
    {
        config(['services.marketing.ga4_measurement_id' => null, 'services.marketing.ga4_legacy_measurement_id' => null]);

        $this->assertStringNotContainsString('googletagmanager.com', $this->visit('/en')->getContent());
    }

    // ---- 9. Links to gymivida.com and the hand-off token ----

    public function test_9_out_link_carries_a_fresh_token_from_this_visitors_cookie(): void
    {
        $footer = $this->visit(self::CAMPAIGN_URL)->getContent();
        $this->assertStringContainsString('/out/gymivida?to=%2Far%2Faffiliate', $footer);
        $this->assertStringNotContainsString('gv_at=', $footer, 'never in the HTML');

        $response = $this->visit('/out/gymivida?to=' . rawurlencode('/ar/affiliate') . '&_gl=1*abc*_ga*MTIz');
        $response->assertStatus(302);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://gymivida.test/ar/affiliate?gv_at=', $location);
        $this->assertStringContainsString('&_gl=1%2Aabc%2A_ga%2AMTIz', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $touches = AttributionToken::verify($query['gv_at'], self::SECRET);
        $this->assertSame('202701_b2b_demo_newcairo', $touches['ft']['campaign']);
    }

    public function test_out_link_without_attribution_has_no_token(): void
    {
        $location = $this->visit('/out/gymivida?to=/terms')->headers->get('Location');

        $this->assertSame('https://gymivida.test/terms', $location);
    }

    public function test_out_link_is_not_an_open_redirect(): void
    {
        foreach (['https://evil.test/x', '//evil.test/x', '/\\evil.test', "/\tx", 'evil.test', ''] as $to) {
            $location = $this->visit('/out/gymivida?to=' . rawurlencode($to))->headers->get('Location');
            $this->assertSame('https://gymivida.test/', $location, $to);
        }

        $this->assertSame(
            'https://gymivida.test/admin/site-settings?step=4',
            $this->visit('/out/gymivida?to=' . rawurlencode('/admin/site-settings?step=4'))->headers->get('Location'),
        );
    }

    public function test_incoming_hand_off_token_is_merged(): void
    {
        $touch = [
            'source' => 'google', 'medium' => 'cpc', 'campaign' => 'from_gymivida', 'content' => null, 'term' => null,
            'gclid' => 'G1', 'gbraid' => null, 'wbraid' => null, 'fbclid' => null,
            'landing_page' => '/en', 'referrer' => null, 'captured_at' => now()->subDay()->utc()->format('Y-m-d\TH:i:s\Z'),
        ];
        $token = AttributionToken::sign(['first_touch' => $touch, 'last_touch' => $touch], self::SECRET);

        $this->visit('/en?gv_at=' . $token, 'https://gymivida.test/en');

        $this->assertSame('from_gymivida', $this->gvAttr()['first_touch']['campaign']);
        $this->assertNull($this->gvAttr()['first_touch']['gclid'], 'click ID needs marketing consent here too');

        // Bad signature: ignored.
        $this->jar = [];
        $this->visit('/en?gv_at=' . $token . 'x');
        $this->assertNull($this->gvAttr());
    }

    // ---- gv_at hand-off from gymivida.com (spec: docs in the PR / AttributionToken) ----

    private function handOffTouch(string $campaign, string $capturedAt, array $extra = []): array
    {
        return array_merge([
            'source' => 'google', 'medium' => 'cpc', 'campaign' => $campaign, 'content' => null, 'term' => null,
            'gclid' => null, 'gbraid' => null, 'wbraid' => null, 'fbclid' => null,
            'landing_page' => '/en', 'referrer' => 'https://www.google.com', 'captured_at' => $capturedAt,
        ], $extra);
    }

    /** A token as gymivida.com builds it: base64url(JSON).base64url(raw HMAC-SHA256), no padding. */
    private function handOffToken(?array $ft, ?array $lt, ?int $iat = null, string $secret = self::SECRET, ?array $json = null): string
    {
        $b64url = fn (string $bytes) => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
        $payload = $b64url(json_encode($json ?? ['v' => 1, 'iat' => $iat ?? time(), 'ft' => $ft, 'lt' => $lt], JSON_UNESCAPED_SLASHES));

        return $payload . '.' . $b64url(hash_hmac('sha256', $payload, $secret, true));
    }

    private function defaultHandOff(): string
    {
        return $this->handOffToken(
            $this->handOffTouch('gv_first', now()->subDays(3)->utc()->format('Y-m-d\TH:i:s\Z'), ['gclid' => 'GCLID_FT']),
            $this->handOffTouch('gv_last', now()->subHour()->utc()->format('Y-m-d\TH:i:s\Z'), ['source' => 'facebook', 'medium' => 'paid_social', 'fbclid' => 'FBCLID_LT', 'gclid' => null]),
        );
    }

    public function test_gv_at_signed_token_is_merged_and_sent_with_demo_and_every_registration_call(): void
    {
        config(['services.marketing.attribution_on_submit' => true]);
        $this->browserCookies(['gv_consent' => self::MARKETING]);

        $this->visit('/en/pricing?gv_at=' . $this->defaultHandOff(), 'https://gymivida.test/en')
            ->assertStatus(302)
            ->assertRedirect('https://gymivida.pyraven.com/en/pricing');
        $this->visit('/en/pricing')->assertOk();

        $this->assertSame('gv_first', $this->gvAttr()['first_touch']['campaign']);
        $this->assertSame('gv_last', $this->gvAttr()['last_touch']['campaign']);

        $this->createDemo()->assertOk();
        $this->browse('POST', '/api/v1/registration/start', ['external_plan_id' => '1'])->assertOk();
        $this->browse('POST', '/api/v1/registration/draft', $this->step1())->assertOk();
        $this->browse('POST', '/api/v1/registration/step', $this->step1())->assertOk();
        $this->finalSubmit(['gym_type' => 'mixed'])->assertOk();

        foreach (['/api/v1/demo-sessions', '/api/v1/gym-registrations', '/save-draft', '/submit-step', '/submit'] as $call) {
            $attribution = $this->sentTo($call)->data()['attribution'] ?? null;
            $this->assertIsArray($attribution, "{$call} carries attribution");
            $this->assertSame(['gv_first', 'GCLID_FT'], [$attribution['first_touch']['campaign'], $attribution['first_touch']['gclid']], $call);
            $this->assertSame(['facebook', 'gv_last', 'FBCLID_LT'], [$attribution['last_touch']['source'], $attribution['last_touch']['campaign'], $attribution['last_touch']['fbclid']], $call);
        }
    }

    public function test_submit_carries_attribution_only_with_its_flag(): void
    {
        $this->assertFalse(config('services.marketing.attribution_on_submit'), 'off by default');
        $this->visit(self::CAMPAIGN_URL);
        $this->browse('POST', '/api/v1/registration/start', ['external_plan_id' => '1']);
        $this->finalSubmit(['gym_type' => 'mixed'])->assertOk();
        $submit = $this->sentTo('/submit')->data();
        $this->assertArrayNotHasKey('attribution', $submit);
        $this->assertArrayNotHasKey('consent', $submit);

        config(['services.marketing.attribution_on_submit' => true]);
        Http::swap(new \Illuminate\Http\Client\Factory());
        $this->fakePlatform();
        $this->browse('POST', '/api/v1/registration/start', ['external_plan_id' => '1']);
        $this->finalSubmit(['gym_type' => 'mixed'])->assertOk();
        $submit = $this->sentTo('/submit')->data();
        $this->assertSame('202701_b2b_demo_newcairo', $submit['attribution']['first_touch']['campaign']);
        $this->assertSame(['analytics' => false, 'ads' => false], $submit['consent']);
        $this->assertSame('mixed', $submit['gym_type']);
    }

    public function test_gv_at_first_touch_is_replaced_only_by_an_earlier_one(): void
    {
        $this->browserCookies(['gv_consent' => self::ANALYTICS]);
        $this->visit('/en?utm_source=newsletter&utm_campaign=own_ft');
        $mine = $this->gvAttr()['first_touch']['captured_at'];

        // Later first touch from gymivida.com: ours stays; its newer, different last touch wins.
        $this->visit('/en?gv_at=' . $this->handOffToken(
            $this->handOffTouch('later_ft', now()->addMinute()->utc()->format('Y-m-d\TH:i:s\Z')),
            $this->handOffTouch('newer_lt', now()->addMinutes(2)->utc()->format('Y-m-d\TH:i:s\Z')),
        ));
        $this->assertSame(['own_ft', $mine], [$this->gvAttr()['first_touch']['campaign'], $this->gvAttr()['first_touch']['captured_at']]);
        $this->assertSame('newer_lt', $this->gvAttr()['last_touch']['campaign']);

        // Earlier first touch: replaces ours. Older last touch: ignored.
        $this->visit('/en?gv_at=' . $this->handOffToken(
            $this->handOffTouch('earlier_ft', now()->subDays(10)->utc()->format('Y-m-d\TH:i:s\Z')),
            $this->handOffTouch('older_lt', now()->subDays(9)->utc()->format('Y-m-d\TH:i:s\Z')),
        ));
        $this->assertSame('earlier_ft', $this->gvAttr()['first_touch']['campaign']);
        $this->assertSame('newer_lt', $this->gvAttr()['last_touch']['campaign']);
    }

    public function test_gv_at_click_ids_are_dropped_without_marketing_consent(): void
    {
        foreach (['essential only' => self::ESSENTIAL, 'analytics only' => self::ANALYTICS, 'no choice yet' => null] as $why => $consent) {
            $this->jar = $consent ? ['gv_consent' => $consent] : [];
            Http::swap(new \Illuminate\Http\Client\Factory());
            $this->fakePlatform();

            $this->visit('/en?gv_at=' . $this->defaultHandOff())->assertStatus(302);
            $this->visit('/en');

            $this->assertSame('gv_first', $this->gvAttr()['first_touch']['campaign'], $why);
            foreach (['first_touch', 'last_touch'] as $slot) {
                foreach (['gclid', 'gbraid', 'wbraid', 'fbclid'] as $id) {
                    $this->assertNull($this->gvAttr()[$slot][$id], "{$why}: {$slot}.{$id} not stored");
                }
            }

            $this->createDemo()->assertOk();
            $sent = $this->sentTo('/api/v1/demo-sessions')->data()['attribution'];
            $this->assertSame('gv_last', $sent['last_touch']['campaign'], $why);
            $this->assertNull($sent['first_touch']['gclid'], "{$why}: not sent");
            $this->assertNull($sent['last_touch']['fbclid'], "{$why}: not sent");
        }
    }

    public function test_gv_at_bad_tokens_are_ignored_without_an_error_page(): void
    {
        $ft = $this->handOffTouch('bad', now()->subDay()->utc()->format('Y-m-d\TH:i:s\Z'), ['gclid' => 'X']);
        $good = $this->handOffToken($ft, $ft);
        [$payload, $signature] = explode('.', $good);

        $tokens = [
            'forged signature' => $payload . '.' . strrev($signature),
            'other secret' => $this->handOffToken($ft, $ft, secret: 'not-the-shared-secret'),
            'expired' => $this->handOffToken($ft, $ft, time() - 3700),
            'too far in the future' => $this->handOffToken($ft, $ft, time() + 400),
            'three parts' => $good . '.' . $signature,
            'one part' => $payload,
            'invalid JSON' => (function () {
                $p = rtrim(strtr(base64_encode('{"v":1,'), '+/', '-_'), '=');

                return $p . '.' . rtrim(strtr(base64_encode(hash_hmac('sha256', $p, self::SECRET, true)), '+/', '-_'), '=');
            })(),
            'v is 2' => $this->handOffToken(null, null, json: ['v' => 2, 'iat' => time(), 'ft' => $ft, 'lt' => $ft]),
            'iat not an integer' => $this->handOffToken(null, null, json: ['v' => 1, 'iat' => (string) time(), 'ft' => $ft, 'lt' => $ft]),
            'oversized' => $this->handOffToken(null, null, json: ['v' => 1, 'iat' => time(), 'ft' => $ft, 'lt' => $ft, 'x' => str_repeat('a', 4000)]),
        ];

        foreach ($tokens as $why => $token) {
            $this->jar = ['gv_consent' => self::MARKETING];
            $this->visit('/en?gv_at=' . rawurlencode($token))
                ->assertStatus(302)
                ->assertRedirect('https://gymivida.pyraven.com/en');
            $this->assertNull($this->gvAttr(), "{$why}: not merged");
            $this->visit('/en')->assertOk();
        }

        // Control: the same touch in a good token is merged, so the cases above failed for their reason.
        $this->jar = ['gv_consent' => self::MARKETING];
        $this->visit('/en?gv_at=' . $good);
        $this->assertSame('bad', $this->gvAttr()['first_touch']['campaign']);
    }

    public function test_gv_at_ttl_comes_from_config(): void
    {
        config(['services.marketing.attribution_link_ttl' => 60]);
        $ft = $this->handOffTouch('ttl', now()->subDay()->utc()->format('Y-m-d\TH:i:s\Z'));

        $this->visit('/en?gv_at=' . $this->handOffToken($ft, $ft, time() - 120));
        $this->assertNull($this->gvAttr());

        $this->visit('/en?gv_at=' . $this->handOffToken($ft, $ft, time() - 30));
        $this->assertSame('ttl', $this->gvAttr()['first_touch']['campaign']);
    }

    public function test_gv_at_redirect_removes_only_the_parameter(): void
    {
        $token = $this->defaultHandOff();

        $this->assertSame(
            'https://gymivida.pyraven.com/ar/demo?utm_source=x&b=%D8%A8',
            $this->visit('/ar/demo?utm_source=x&gv_at=' . $token . '&b=%D8%A8')->headers->get('Location'),
        );
        $this->assertSame('https://gymivida.pyraven.com/en', $this->visit('/en?gv_at[]=a')->headers->get('Location'), 'array form');
        $this->assertSame('https://gymivida.pyraven.com/en?a=1', $this->visit('/en?a=1&gv.at=a')->headers->get('Location'), 'PHP reads gv.at as gv_at');

        $redirect = $this->visit('/en?gv_at=' . $token);
        $this->assertStringContainsString('no-store', (string) $redirect->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('gv_at', (string) $redirect->headers->get('Location'));

        // Not a page view: no redirect (JSON / XHR), and no parameter: nothing to do.
        $this->visit('/en')->assertOk();
        $this->browse('GET', '/api/v1/registration/current?gv_at=' . $token)->assertHeaderMissing('Location');
    }

    public function test_gv_at_is_ignored_completely_without_a_secret(): void
    {
        config(['services.marketing.attribution_link_secret' => '']);

        $this->visit('/en?gv_at=' . $this->defaultHandOff())->assertOk();
        $this->assertNull($this->gvAttr());
    }

    // ---- 10. API failures never depend on attribution ----

    public function test_10_platform_error_still_gives_a_clear_error(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        $this->fakePlatform(500);

        $this->visit(self::CAMPAIGN_URL);
        $this->createDemo()->assertStatus(502)->assertJsonPath('success', false)->assertJsonStructure(['message']);
    }

    public function test_broken_attribution_cookie_never_blocks_a_form(): void
    {
        $this->browserCookies(['gv_attr' => '{"v":1,"first_touch":"broken', 'gv_consent' => '%%%']);

        $this->createDemo()->assertOk();
        $body = $this->sentTo('/api/v1/demo-sessions')->data();
        $this->assertArrayNotHasKey('attribution', $body);
        $this->assertSame('Iron Temple', $body['gym_name']);
    }

    // ---- 11. Meta Pixel ----

    public function test_11_meta_pixel_off_by_default(): void
    {
        foreach (['/en', '/ar/demo', '/en/register'] as $page) {
            $this->assertStringNotContainsString('connect.facebook.net', $this->visit($page)->getContent(), $page);
        }
    }

    public function test_meta_pixel_when_enabled_waits_for_marketing_consent(): void
    {
        config(['services.marketing.meta_pixel_enabled' => true]);
        $html = $this->visit('/en')->getContent();

        $this->assertStringContainsString("fbq('init', \"1685090403358302\")", $html);
        $this->assertStringContainsString('if (!c || !c.marketing || c.legacy) return;', $html);
        $this->assertStringContainsString("fbq('set', 'autoConfig', false, \"1685090403358302\")", $html);
        $this->assertStringNotContainsString('em:', $html, 'no advanced matching');
    }

    // ---- Caching and the root redirect ----

    public function test_campaign_pages_are_never_publicly_cacheable(): void
    {
        $cacheControl = (string) $this->visit(self::CAMPAIGN_URL . '&gclid=X')->headers->get('Cache-Control');

        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringNotContainsString('public', $cacheControl);
    }

    public function test_root_redirect_keeps_the_campaign(): void
    {
        $this->get('/?utm_source=facebook&gclid=X')->assertRedirect('/en?utm_source=facebook&gclid=X');
    }
}
