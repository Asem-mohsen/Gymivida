<?php

namespace Tests;

use App\Models\Feature;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests must never touch a real database, even when the machine has DB_* set or a
        // cached config: stop before any query instead of trusting phpunit.xml alone.
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");
        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException("Tests only run on in-memory sqlite, not on [{$connection}: {$database}].");
        }

        // A request nobody faked would reach the live gym platform.
        Http::preventStrayRequests();
    }

    /**
     * Build the site's tables in the in-memory test database and fill them with the seeded content.
     */
    protected function useMarketingDatabase(): void
    {
        Artisan::call('migrate', ['--force' => true]);
        $this->seed(DatabaseSeeder::class);
        $this->matchLivePlans();
    }

    /**
     * The live plans were edited in the admin panel after seeding: Arabic names, and a
     * branch limit on the two smaller plans.
     */
    private function matchLivePlans(): void
    {
        $branches = Feature::where('key', 'multi-branch_management')->firstOrFail();

        foreach (['Starter' => ['الأساسية', 2], 'Professional' => ['الاحترافية', 6], 'Enterprise' => ['المؤسسات', null]] as $name => [$arabic, $limit]) {
            $plan = Product::where('name->en', $name)->firstOrFail();
            $plan->setTranslation('name', 'ar', $arabic)->save();
            $plan->features()->syncWithoutDetaching([$branches->id => ['order' => 99, 'limit' => $limit]]);
        }
    }
}
