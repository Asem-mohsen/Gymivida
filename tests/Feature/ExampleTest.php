<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The bare domain permanently redirects to the default-locale home page.
     */
    public function test_root_redirects_to_default_locale(): void
    {
        $this->get('/')->assertStatus(301)->assertRedirect('/en');
    }
}
