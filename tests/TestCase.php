<?php

namespace Tests;

use Abirhossain\LaravelQueryWatchdog\LaravelQueryWatchdogServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('query-watchdog.enabled', true);
        $app['config']->set('query-watchdog.dashboard.enabled', false);
        $app['config']->set('query-watchdog.slow_query_ms', 1);
        $app['config']->set('query-watchdog.sample_rate_normal_queries', 1.0);
    }

    protected function getPackageProviders($app): array
    {
        return [
            LaravelQueryWatchdogServiceProvider::class,
        ];
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
