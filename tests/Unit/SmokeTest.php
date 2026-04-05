<?php

namespace Tests\Unit;

use Tests\TestCase;

class SmokeTest extends TestCase
{
    public function test_package_provider_is_loaded(): void
    {
        $this->assertNotNull($this->app->getProvider(\Abirhossain\LaravelQuerySentinel\LaravelQuerySentinelServiceProvider::class));
    }
}
