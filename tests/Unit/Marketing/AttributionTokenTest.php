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
