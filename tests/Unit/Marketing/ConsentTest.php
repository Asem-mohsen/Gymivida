<?php

declare(strict_types=1);

namespace Tests\Unit\Marketing;

use App\Support\Marketing\Consent;
use PHPUnit\Framework\TestCase;

class ConsentTest extends TestCase
{
    public function test_current_cookie(): void
    {
        $c = Consent::fromCookie('{"v":1,"analytics":true,"marketing":true,"ts":1704362400000}');
        $this->assertTrue($c->analytics);
        $this->assertTrue($c->marketing);
        $this->assertTrue($c->answered);
        $this->assertSame(['analytics' => true, 'ads' => true], $c->toApi());

        $essential = Consent::fromCookie('{"v":1,"analytics":false,"marketing":false,"ts":1}');
        $this->assertTrue($essential->refusedMarketing());
        $this->assertTrue(Consent::fromCookie('{"v":1,"analytics":true,"marketing":false,"ts":1}')->refusedMarketing());
    }

    public function test_marketing_needs_analytics(): void
    {
        $this->assertFalse(Consent::fromCookie('{"v":1,"analytics":false,"marketing":true,"ts":1}')->marketing);
    }

    public function test_old_banner_values_have_not_answered_the_new_question(): void
    {
        $granted = Consent::fromCookie('granted');
        $this->assertTrue($granted->analytics);
        $this->assertFalse($granted->marketing);
        $this->assertFalse($granted->answered);
        $this->assertFalse($granted->refusedMarketing());

        $this->assertFalse(Consent::fromCookie('denied')->analytics);
    }

    public function test_missing_or_garbage_means_nothing_granted(): void
    {
        foreach ([null, '', 'yes', '{"v":2,"analytics":true,"marketing":true}', '{"v":1,"analytics":"true","marketing":true}', ['x']] as $raw) {
            $c = Consent::fromCookie($raw);
            $this->assertFalse($c->analytics);
            $this->assertFalse($c->marketing);
            $this->assertFalse($c->answered);
        }
    }
}
