<?php

namespace Skrynya\Laravel\SystemInfo\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Skrynya\Laravel\SystemInfo\SystemInfoServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [SystemInfoServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('system_info.database.enabled', false);
        $app['config']->set('system_info.redis.enabled', false);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('session.driver', 'array');
        $app['config']->set('queue.default', 'sync');
    }
}
