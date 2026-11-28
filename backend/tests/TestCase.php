<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = DB::connection();
        if (! $app->environment('testing')
            || $connection->getDriverName() !== 'mysql'
            || $connection->getDatabaseName() !== 'exercise_builder_testing'
            || $connection->selectOne('SELECT DATABASE() AS name', [], false)->name !== 'exercise_builder_testing') {
            throw new RuntimeException('PHPUnit requires the exercise_builder_testing MySQL database.');
        }

        return $app;
    }
}
