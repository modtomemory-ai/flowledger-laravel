<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $db = $app->make('db')->connection();
        if (! $app->environment('testing') || $db->getDriverName() !== 'pgsql' ||
            $db->selectOne('select current_database() as name')->name !== 'flowledger_test') {
            throw new \LogicException('The test suite requires a dedicated flowledger_test PostgreSQL database.');
        }

        return $app;
    }
}
