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
