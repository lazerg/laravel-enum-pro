<?php

declare(strict_types=1);

namespace Tests;

use Lazerg\LaravelEnumPro\EnumProServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Boots a Laravel app with the package's service provider, for translator and Artisan tests.
 */
abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [EnumProServiceProvider::class];
    }
}
