<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $database = $app->make('db')->connection();

        // Kiểm tra trước khi RefreshDatabase chạy migrations trong quá trình setUp.
        if ($database->getDriverName() !== 'sqlite' || $database->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('FitTrack tests require an SQLite in-memory connection.');
        }

        return $app;
    }
}
