<?php

declare(strict_types=1);

namespace Tests\Unit\Marketing;

use App\Support\Marketing\AttributionToken;
use PHPUnit\Framework\TestCase;

class AttributionTokenTest extends TestCase
{
    private const SECRET = 'test-secret-0123456789abcdef';

    private function state(): array
    {
        $touch = [
            'source' => 'facebook', 'medium' => 'paid_social', 'campaign' => '202701_b2b_demo_newcairo',
            'content' => null, 'term' => null, 'gclid' => null, 'gbraid' => null, 'wbraid' => null, 'fbclid' => null,
            'landing_page' => '/ar/demo', 'referrer' => 'https://m.facebook.com', 'captured_at' => '2027-01-04T10:12:00Z',
        ];

        return ['v' => 1, 'first_touch' => $touch, 'last_touch' => $touch];
    }

    public function test_round_trip(): void
    {
        $token = AttributionToken::sign($this->state(), self::SECRET, 1000);

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $token);
        $this->assertSame(['ft' => $this->state()['first_touch'], 'lt' => $this->state()['last_touch']], AttributionToken::verify($token, self::SECRET, 1000 + 3600));
    }

    public function test_payload_has_touches_only(): void
    {
        $token = AttributionToken::sign($this->state(), self::SECRET, 1000);
        $payload = json_decode(base64_decode(strtr(explode('.', $token)[0], '-_', '+/')), true);

        $this->assertSame(['v', 'iat', 'ft', 'lt'], array_keys($payload));
        $this->assertSame(1000, $payload['iat']);
    }

    public function test_rejects_expired_tampered_wrong_secret_and_garbage(): void
    {
        $token = AttributionToken::sign($this->state(), self::SECRET, 1000);

        $this->assertNull(AttributionToken::verify($token, self::SECRET, 1000 + 3601));
        $this->assertNull(AttributionToken::verify($token, 'other-secret', 1000));
        $this->assertNull(AttributionToken::verify($token, '', 1000));
        [$payload, $sig] = explode('.', $token);
        $this->assertNull(AttributionToken::verify($payload . 'x.' . $sig, self::SECRET, 1000));
        $this->assertNull(AttributionToken::verify('abc', self::SECRET, 1000));
        $this->assertNull(AttributionToken::verify(['x'], self::SECRET, 1000));
        $this->assertNull(AttributionToken::sign($this->state(), ''));
    }

    // ---- gv_at spec (must match gymivida.com exactly) ----

    /** Fixed vector: hash_hmac('sha256', $payload, $secret, true), then base64url (cross-checked with openssl). */
    private const VECTOR_SECRET = 'gymivida-test-vector-secret';
    private const VECTOR_JSON = '{"v":1,"iat":1796126400,"ft":null,"lt":{"source":"google","medium":"cpc","campaign":"vector","gclid":"VG1","captured_at":"2026-12-01T10:00:00Z"}}';
    private const VECTOR_PAYLOAD = 'eyJ2IjoxLCJpYXQiOjE3OTYxMjY0MDAsImZ0IjpudWxsLCJsdCI6eyJzb3VyY2UiOiJnb29nbGUiLCJtZWRpdW0iOiJjcGMiLCJjYW1wYWlnbiI6InZlY3RvciIsImdjbGlkIjoiVkcxIiwiY2FwdHVyZWRfYXQiOiIyMDI2LTEyLTAxVDEwOjAwOjAwWiJ9fQ';
    private const VECTOR_SIGNATURE = 'BATXdfwnttkjOcKsx2cLVKIYABi9lmoO01dlw09RS6s';

    public function test_fixed_test_vector(): void
    {
        $b64url = fn (string $bytes) => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');

        $this->assertSame(self::VECTOR_PAYLOAD, $b64url(self::VECTOR_JSON));
        $this->assertSame(self::VECTOR_SIGNATURE, $b64url(hash_hmac('sha256', self::VECTOR_PAYLOAD, self::VECTOR_SECRET, true)));

        $touches = AttributionToken::verify(self::VECTOR_PAYLOAD . '.' . self::VECTOR_SIGNATURE, self::VECTOR_SECRET, 1796126400);
        $this->assertNull($touches['ft']);
        $this->assertSame(['google', 'cpc', 'vector', 'VG1', null], [
            $touches['lt']['source'], $touches['lt']['medium'], $touches['lt']['campaign'], $touches['lt']['gclid'], $touches['lt']['fbclid'],
        ]);
        $this->assertNull(AttributionToken::verify(self::VECTOR_PAYLOAD . '.' . self::VECTOR_SIGNATURE, 'other', 1796126400));
    }

    private function signJson(string $json, string $secret = self::SECRET): string
    {
        $b64url = fn (string $bytes) => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
        $payload = $b64url($json);

        return $payload . '.' . $b64url(hash_hmac('sha256', $payload, $secret, true));
    }

    private function touchJson(): string
    {
        return json_encode($this->state()['first_touch']);
    }

    public function test_iat_window_uses_the_ttl_and_allows_300_seconds_of_skew(): void
    {
        $token = AttributionToken::sign($this->state(), self::SECRET, 10_000);

        $this->assertNotNull(AttributionToken::verify($token, self::SECRET, 10_000 - 300), '300 s in the future');
        $this->assertNull(AttributionToken::verify($token, self::SECRET, 10_000 - 301), 'more than 300 s in the future');
        $this->assertNotNull(AttributionToken::verify($token, self::SECRET, 10_000 + 3600), 'default TTL 3600 s');
        $this->assertNull(AttributionToken::verify($token, self::SECRET, 10_000 + 3601));
        $this->assertNotNull(AttributionToken::verify($token, self::SECRET, 10_000 + 600, 600), 'ATTRIBUTION_LINK_TTL');
        $this->assertNull(AttributionToken::verify($token, self::SECRET, 10_000 + 601, 600));
    }

    public function test_rejects_malformed_tokens(): void
    {
        $t = $this->touchJson();
        $now = 5000;
        $cases = [
            'invalid JSON' => $this->signJson('{"v":1,"iat":5000,'),
            'JSON not an object' => $this->signJson('"hello"'),
            'v is 2' => $this->signJson('{"v":2,"iat":5000,"ft":' . $t . ',"lt":' . $t . '}'),
            'v is "1"' => $this->signJson('{"v":"1","iat":5000,"ft":' . $t . ',"lt":' . $t . '}'),
            'iat is a string' => $this->signJson('{"v":1,"iat":"5000","ft":' . $t . ',"lt":' . $t . '}'),
            'iat is a float' => $this->signJson('{"v":1,"iat":5000.5,"ft":' . $t . ',"lt":' . $t . '}'),
            'iat missing' => $this->signJson('{"v":1,"ft":' . $t . ',"lt":' . $t . '}'),
        ];
        foreach ($cases as $why => $token) {
            $this->assertNull(AttributionToken::verify($token, self::SECRET, $now), $why);
        }

        $good = $this->signJson('{"v":1,"iat":5000,"ft":' . $t . ',"lt":null}');
        $this->assertNotNull(AttributionToken::verify($good, self::SECRET, $now), 'control: well-formed token');
        [$payload, $sig] = explode('.', $good);
        $this->assertNull(AttributionToken::verify($payload, self::SECRET, $now), 'one part');
        $this->assertNull(AttributionToken::verify($good . '.' . $sig, self::SECRET, $now), 'three parts');
        $this->assertNull(AttributionToken::verify($payload . '.' . $sig . '=', self::SECRET, $now), 'padding is not base64url');
        $this->assertNull(AttributionToken::verify($payload . '.' . strrev($sig), self::SECRET, $now), 'forged signature');
        $this->assertNull(AttributionToken::verify($this->signJson('{"v":1,"iat":5000,"ft":' . $t . ',"lt":null}', 'attacker'), self::SECRET, $now), 'signed with another secret');
    }

    public function test_rejects_tokens_over_4096_characters(): void
    {
        $long = json_encode(['v' => 1, 'iat' => 5000, 'ft' => $this->state()['first_touch'], 'lt' => null, 'pad' => '']);
        $build = function (int $length) use ($long) {
            // Grow the padding field until the token is exactly $length characters.
            for ($pad = 0; ; $pad++) {
                $token = $this->signJson(str_replace('"pad":""', '"pad":"' . str_repeat('x', $pad) . '"', $long));
                if (strlen($token) >= $length) {
                    return $token;
                }
            }
        };

        $atLimit = $build(4096);
        $this->assertSame(4096, strlen($atLimit));
        $this->assertNotNull(AttributionToken::verify($atLimit, self::SECRET, 5000), 'exactly 4096 characters');
        $over = $build(4097);
        $this->assertGreaterThan(4096, strlen($over));
        $this->assertNull(AttributionToken::verify($over, self::SECRET, 5000));
    }

    /** The Node reference implementation from the API contract signs the same way. */
    public function test_compatible_with_the_node_reference(): void
    {
        if (! is_executable('/usr/bin/node') && trim((string) shell_exec('command -v node')) === '') {
            $this->markTestSkipped('node is not installed');
        }

        $script = <<<'JS'
const b64url = b => Buffer.from(b).toString('base64').replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');
const [secret, ft, lt] = process.argv.slice(1);
const payload = b64url(JSON.stringify({ v: 1, iat: Math.floor(Date.now()/1000), ft: JSON.parse(ft), lt: JSON.parse(lt) }));
const sig = b64url(require('crypto').createHmac('sha256', secret).update(payload).digest());
process.stdout.write(`${payload}.${sig}`);
JS;
        $touch = json_encode($this->state()['first_touch']);
        $token = shell_exec('node -e ' . escapeshellarg($script) . ' ' . escapeshellarg(self::SECRET) . ' ' . escapeshellarg($touch) . ' ' . escapeshellarg($touch));

        $this->assertSame($this->state()['first_touch'], AttributionToken::verify($token, self::SECRET)['ft']);
    }
}
