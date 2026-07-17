<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        if (file_exists(dirname(__DIR__).'/bootstrap/cache/config.php')) {
            throw new RuntimeException(
                'Refusing to run tests with cached configuration. Run "php artisan optimize:clear" first.'
            );
        }

        $app = require Application::inferBasePath().'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        $database = config('database.connections.pgsql.database');

        if (! $app->environment('testing') || config('database.default') !== 'pgsql' || ! str_ends_with((string) $database, '_test')) {
            throw new RuntimeException('Tests must run in the testing environment against a dedicated "*_test" Postgres database.');
        }

        return $app;
    }
}
