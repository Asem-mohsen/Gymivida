<?php

declare(strict_types=1);

namespace Tests\Unit\Marketing;

use App\Support\Marketing\Attribution;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AttributionTest extends TestCase
{
    private const HOST = 'gymivida.pyraven.com';

    private function visit(array $query = [], ?string $referer = null, string $path = '/ar/demo', string $at = '2027-01-04T10:12:00Z'): ?array
    {
        return Attribution::touchFromVisit($query, $referer, $path, [self::HOST, 'staging.gymivida.example'], new DateTimeImmutable($at));
    }

    public function test_utm_touch_matches_the_contract(): void
    {
        $touch = $this->visit([
            'utm_source' => 'Facebook', 'utm_medium' => 'Paid_Social', 'utm_campaign' => '202701_b2b_demo_newcairo',
            'utm_content' => 'r07_trial60_ar', 'fbclid' => 'IwAR0abc-_x',
        ], 'https://m.facebook.com/some/path?x=1');

        $this->assertSame([
            'source' => 'facebook', 'medium' => 'paid_social', 'campaign' => '202701_b2b_demo_newcairo',
            'content' => 'r07_trial60_ar', 'term' => null,
            'gclid' => null, 'gbraid' => null, 'wbraid' => null, 'fbclid' => 'IwAR0abc-_x',
            'landing_page' => '/ar/demo', 'referrer' => 'https://m.facebook.com',
            'captured_at' => '2027-01-04T10:12:00Z',
        ], $touch);
    }

    public static function notATouch(): array
    {
        return [
            'direct' => [[], null],
            'internal navigation' => [[], 'https://gymivida.pyraven.com/en/pricing'],
            'gymivida.com' => [[], 'https://gymivida.com/en'],
            'www.gymivida.com' => [[], 'https://www.gymivida.com/'],
            'paymob' => [[], 'https://accept.paymob.com/api/acceptance'],
            'stripe' => [[], 'https://checkout.stripe.com/c/pay'],
            'fawry' => [[], 'https://www.fawry.com/'],
            'google sign-in' => [[], 'https://accounts.google.com/'],
            'apple sign-in' => [[], 'https://appleid.apple.com/'],
            'utm without source' => [['utm_campaign' => 'x'], null],
            'not http' => [[], 'android-app://com.google.android.gm/'],
            'configured gymivida host (staging)' => [[], 'https://staging.gymivida.example/en'],
        ];
    }

    #[DataProvider('notATouch')]
    public function test_not_a_new_touch(array $query, ?string $referer): void
    {
        $this->assertNull($this->visit($query, $referer));
    }

    public function test_google_click_id_without_utms(): void
    {
        $touch = $this->visit(['gbraid' => 'abc']);

        $this->assertSame('google', $touch['source']);
        $this->assertSame('cpc', $touch['medium']);
        $this->assertSame('abc', $touch['gbraid']);
        $this->assertNull($touch['referrer']);
    }

    public function test_fbclid_from_instagram(): void
    {
        $this->assertSame('instagram', $this->visit(['fbclid' => 'x1'], 'https://l.instagram.com/')['source']);
        $this->assertSame('facebook', $this->visit(['fbclid' => 'x1'])['source']);
    }

    public function test_external_referrer_without_utms(): void
    {
        $touch = $this->visit([], 'https://lm.facebook.com/l.php?u=x');

        $this->assertSame('facebook.com', $touch['source']);
        $this->assertSame('referral', $touch['medium']);
        $this->assertSame('https://lm.facebook.com', $touch['referrer']);
        $this->assertSame('example.org', $this->visit([], 'https://www.example.org/a')['source']);
    }

    public function test_personal_data_in_utms_is_dropped(): void
    {
        $touch = $this->visit([
            'utm_source' => 'newsletter',
            'utm_term' => 'owner@gym.com',
            'utm_content' => '+20 100 123 4567',
            'utm_campaign' => '20270104_launch',
        ]);

        $this->assertNull($touch['term']);
        $this->assertNull($touch['content']);
        $this->assertSame('20270104_launch', $touch['campaign']);
        // A source that is personal data means no touch at all.
        $this->assertNull($this->visit(['utm_source' => 'a@b.co']));
    }

    public function test_invalid_click_ids_and_long_values_are_cleaned(): void
    {
        $touch = $this->visit(['utm_source' => str_repeat('a', 400), 'gclid' => 'bad value<script>']);

        $this->assertSame(150, mb_strlen($touch['source']));
        $this->assertNull($touch['gclid']);
    }

    public function test_first_touch_is_kept_and_last_touch_changes_only_for_a_new_campaign(): void
    {
        $a = $this->visit(['utm_source' => 'facebook', 'utm_medium' => 'paid_social', 'utm_campaign' => 'a'], null, '/ar/demo', '2027-01-01T00:00:00Z');
        $state = Attribution::merge(null, $a);
        $this->assertSame($a, $state['first_touch']);
        $this->assertSame($a, $state['last_touch']);

        // Same campaign again on another page: nothing changes.
        $again = $this->visit(['utm_source' => 'facebook', 'utm_medium' => 'paid_social', 'utm_campaign' => 'a'], null, '/en', '2027-01-02T00:00:00Z');
        $this->assertSame($state, Attribution::merge($state, $again));

        $b = $this->visit(['utm_source' => 'google', 'utm_medium' => 'cpc', 'utm_campaign' => 'b'], null, '/en', '2027-01-03T00:00:00Z');
        $state = Attribution::merge($state, $b);
        $this->assertSame($a, $state['first_touch']);
        $this->assertSame($b, $state['last_touch']);
    }

    public function test_same_campaign_with_a_new_click_id_fills_it_in(): void
    {
        $state = Attribution::merge(null, $this->visit(['utm_source' => 'google', 'utm_medium' => 'cpc', 'utm_campaign' => 'a']));
        $state = Attribution::merge($state, $this->visit(['utm_source' => 'google', 'utm_medium' => 'cpc', 'utm_campaign' => 'a', 'gclid' => 'TEST'], null, '/en', '2027-01-05T00:00:00Z'));

        $this->assertSame('TEST', $state['last_touch']['gclid']);
        $this->assertSame('/ar/demo', $state['last_touch']['landing_page']);
        $this->assertSame('2027-01-04T10:12:00Z', $state['last_touch']['captured_at']);
    }

    public function test_hand_off_keeps_the_earliest_first_touch_and_never_an_older_last_touch(): void
    {
        $old = $this->visit(['utm_source' => 'old'], null, '/', '2026-12-01T00:00:00Z');
        $mine = $this->visit(['utm_source' => 'mine'], null, '/', '2027-01-01T00:00:00Z');
        $newer = $this->visit(['utm_source' => 'newer'], null, '/', '2027-01-02T00:00:00Z');

        $state = Attribution::merge(null, $mine);
        $merged = Attribution::mergeHandOff($state, $old, $old);
        $this->assertSame('old', $merged['first_touch']['source']);
        $this->assertSame('mine', $merged['last_touch']['source']);

        $merged = Attribution::mergeHandOff($state, $mine, $newer);
        $this->assertSame('mine', $merged['first_touch']['source']);
        $this->assertSame('newer', $merged['last_touch']['source']);

        $fromNothing = Attribution::mergeHandOff(null, $old, $newer);
        $this->assertSame('old', $fromNothing['first_touch']['source']);
        $this->assertSame('newer', $fromNothing['last_touch']['source']);
    }

    public function test_cookie_round_trip_and_tampering(): void
    {
        $state = Attribution::merge(null, $this->visit(['utm_source' => 'facebook', 'fbclid' => 'abc']));
        $this->assertSame($state, Attribution::decode(Attribution::encode($state)));

        $this->assertNull(Attribution::decode('not json'));
        $this->assertNull(Attribution::decode('{"v":2}'));
        $this->assertNull(Attribution::decode(json_encode(['v' => 1, 'first_touch' => ['source' => 'x'], 'last_touch' => []])));

        $tampered = $state;
        $tampered['last_touch']['term'] = 'me@example.com';
        $tampered['last_touch']['gclid'] = '<bad>';
        $decoded = Attribution::decode(json_encode($tampered));
        $this->assertNull($decoded['last_touch']['term']);
        $this->assertNull($decoded['last_touch']['gclid']);
    }

    public function test_oversized_state_drops_click_ids_to_fit_a_cookie(): void
    {
        $long = str_repeat('A', 300);
        $first = $this->visit(['utm_source' => str_repeat('s', 150), 'utm_campaign' => str_repeat('c', 150), 'utm_content' => str_repeat('x', 150), 'utm_term' => str_repeat('t', 150), 'gclid' => $long, 'gbraid' => $long, 'wbraid' => $long, 'fbclid' => $long]);
        $last = array_merge($first, ['source' => 'other']);
        $encoded = Attribution::encode(['v' => 1, 'first_touch' => $first, 'last_touch' => $last]);

        $this->assertLessThanOrEqual(3800, strlen(rawurlencode($encoded)));
        $this->assertNotNull(Attribution::decode($encoded));
    }
}
