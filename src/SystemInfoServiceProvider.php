<?php

namespace Skrynya\Laravel\SystemInfo;

use Illuminate\Support\ServiceProvider;

final class SystemInfoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/system_info.php', 'system_info');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/system_info.php' => config_path('system_info.php')], 'system-info-config');
        }
    }
}
