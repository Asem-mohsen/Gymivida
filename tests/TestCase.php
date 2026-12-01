<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    /**
     * Point the test at the site's MySQL schema (phpunit.xml forces sqlite/:memory:) and wrap
     * it in a transaction that is always rolled back. DatabaseTransactions alone doesn't cover
     * this: it opens its transaction before setUp() switches connections, so rows written
     * here would otherwise stay in the real database.
     */
    protected function useMarketingDatabase(): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => 'gymivida-marketing-pyraven',
        ]);
        DB::purge('mysql');

        $connection = DB::connection('mysql');
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(function () use ($connection) {
            while ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
            $connection->disconnect();
        });
    }
}
