<?php

declare(strict_types=1);

namespace Tests\Feature;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Runs tests/js/gv-track.test.cjs: the browser must never send demo_started or
 * gym_registration_submitted to the new GA4 property (gymivida.com sends them server-side).
 */
class GvTrackScriptTest extends TestCase
{
    public function test_ga4_event_routing_script(): void
    {
        $node = (new ExecutableFinder())->find('node');
        if ($node === null) {
            $this->markTestSkipped('node is not installed');
        }

        $process = new Process([$node, '--test', base_path('tests/js/gv-track.test.cjs')]);
        $process->run();

        $this->assertTrue($process->isSuccessful(), $process->getOutput() . $process->getErrorOutput());
    }
}
