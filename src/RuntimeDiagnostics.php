<?php

namespace Skrynya\Laravel\SystemInfo;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Skrynya\Laravel\SystemInfo\Data\ApplicationInfo;
use Skrynya\Laravel\SystemInfo\Data\LaravelRuntimeInfo;
use Skrynya\Laravel\SystemInfo\Data\PhpInfo;
use Skrynya\Laravel\SystemInfo\Data\ServerInfo;
use Skrynya\Laravel\SystemInfo\Data\StorageInfo;
use Throwable;

final readonly class RuntimeDiagnostics
{
    public function __construct(private Application $app, private Repository $config) {}

    public function application(?string $version = null): ApplicationInfo
    {
        return new ApplicationInfo(
            $this->string($this->config->get('app.name')),
            $version ?? $this->string($this->config->get('system_info.version')),
            $this->app->version(),
            $this->app->environment(),
            (bool) $this->config->get('app.debug'),
            $this->app->isDownForMaintenance(),
            $this->string($this->config->get('app.timezone')),
            $this->app->getLocale(),
            $this->string($this->config->get('app.fallback_locale')),
        );
    }

    public function server(?Request $request = null): ServerInfo
    {
        return new ServerInfo(
            PHP_OS_FAMILY,
            php_uname('s').' '.php_uname('r'),
            php_uname('m'),
            $this->string($request?->server('SERVER_SOFTWARE')),
            $this->config->get('system_info.expose_hostname', false) ? (gethostname() ?: null) : null,
        );
    }

    public function php(): PhpInfo
    {
        $opcache = null;
        $jit = null;
        if (function_exists('opcache_get_status')) {
            try {
                $status = @opcache_get_status(false);
                if (is_array($status)) {
                    $opcache = (bool) ($status['opcache_enabled'] ?? false);
                    $jit = (bool) ($status['jit']['enabled'] ?? false);
                } elseif (! filter_var(ini_get('opcache.enable'), FILTER_VALIDATE_BOOLEAN)
                    || (PHP_SAPI === 'cli' && ! filter_var(ini_get('opcache.enable_cli'), FILTER_VALIDATE_BOOLEAN))) {
                    $opcache = $jit = false;
                }
            } catch (Throwable) {
                // Restricted runtime metadata is unknown, not enabled.
            }
        } else {
            $opcache = $jit = false;
        }

        $executionTime = filter_var(ini_get('max_execution_time'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        return new PhpInfo(
            PHP_VERSION,
            PHP_SAPI,
            $this->string(ini_get('memory_limit')),
            memory_get_usage(true),
            memory_get_peak_usage(true),
            $executionTime === false ? null : $executionTime,
            $this->string(ini_get('upload_max_filesize')),
            $this->string(ini_get('post_max_size')),
            $opcache,
            $jit,
        );
    }

    public function storage(): StorageInfo
    {
        $storage = $this->app->storagePath();
        $cache = $this->app->bootstrapPath('cache');
        $path = $this->config->get('system_info.disk_path') ?? $storage;
        $total = $free = $used = $percent = null;
        try {
            // Resolve only a local filesystem directory; never expose the configured path.
            $resolved = is_string($path) && $path !== '' ? @realpath($path) : false;
            if ($resolved !== false && is_dir($resolved)) {
                $capacity = @disk_total_space($resolved);
                $available = @disk_free_space($resolved);
                if ($capacity !== false && $available !== false && $capacity > 0 && $available >= 0 && $available <= $capacity) {
                    $total = (int) $capacity;
                    $free = (int) $available;
                    $used = $total - $free;
                    $percent = round(100 * $used / $total, 1);
                }
            }
        } catch (Throwable) {
            // Missing/unreadable storage is reported as unknown.
        }

        return new StorageInfo($total, $free, $used, $percent, is_writable($storage), is_writable($cache));
    }

    public function laravel(): LaravelRuntimeInfo
    {
        return new LaravelRuntimeInfo(
            $this->string($this->config->get('cache.default')),
            $this->string($this->config->get('session.driver')),
            $this->string($this->config->get('queue.default')),
            $this->string($this->config->get('broadcasting.default')),
            $this->app->configurationIsCached(),
            $this->app->routesAreCached(),
            $this->app->eventsAreCached(),
        );
    }

    private function string(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
