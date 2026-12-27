<?php

namespace Skrynya\Laravel\SystemInfo\Probes;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\Redis;
use Skrynya\Laravel\SystemInfo\Contracts\ServiceProbe;
use Skrynya\Laravel\SystemInfo\Data\ServiceInfo;
use Skrynya\Laravel\SystemInfo\Enums\ServiceStatus;
use Stringable;
use Throwable;

final readonly class RedisProbe implements ServiceProbe
{
    public function __construct(private Repository $config) {}

    public static function key(): string
    {
        return 'redis';
    }

    public function check(): ServiceInfo
    {
        $enabled = $this->config->get('system_info.redis.enabled');
        $connections = $this->activeConnections();
        if ($enabled === false || ($enabled === null && $connections === [])) {
            return new ServiceInfo(ServiceStatus::Disabled);
        }

        $configured = $this->config->get('system_info.redis.connection');
        if (is_string($configured) && $configured !== '') {
            $connections = [$configured];
        } elseif ($connections === []) {
            $connections = ['default'];
        }

        try {
            foreach ($connections as $connection) {
                $pong = Redis::connection($connection)->ping();
                if ($pong !== true && (! is_string($pong) && ! $pong instanceof Stringable
                    || ! in_array(strtoupper((string) $pong), ['PONG', '+PONG'], true))) {
                    return new ServiceInfo(ServiceStatus::Unavailable);
                }
            }
        } catch (Throwable) {
            return new ServiceInfo(ServiceStatus::Unavailable);
        }

        return new ServiceInfo(ServiceStatus::Connected);
    }

    /** @return list<string> */
    private function activeConnections(): array
    {
        $connections = [];
        $store = $this->config->get('cache.default');
        $stores = $this->config->get('cache.stores', []);
        $cache = is_string($store) && is_array($stores) ? ($stores[$store] ?? []) : [];
        if (($cache['driver'] ?? null) === 'redis' || $store === 'redis') {
            $connections[] = $cache['connection'] ?? 'default';
        }
        if ($this->config->get('session.driver') === 'redis') {
            $connections[] = $this->config->get('session.connection') ?? 'default';
        }
        $queue = $this->config->get('queue.default');
        $queues = $this->config->get('queue.connections', []);
        $queueConfig = is_string($queue) && is_array($queues) ? ($queues[$queue] ?? []) : [];
        if (($queueConfig['driver'] ?? null) === 'redis' || $queue === 'redis') {
            $connections[] = $queueConfig['connection'] ?? 'default';
        }

        return array_values(array_unique(array_map(
            fn ($connection) => is_string($connection) && $connection !== '' ? $connection : 'default',
            $connections,
        )));
    }
}
