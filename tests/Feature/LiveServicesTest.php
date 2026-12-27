<?php

use GuzzleHttp\Client as HttpClient;
use Meilisearch\Client;
use Skrynya\Laravel\SystemInfo\Enums\IndexStatus;
use Skrynya\Laravel\SystemInfo\Enums\ServiceStatus;
use Skrynya\Laravel\SystemInfo\Probes\DatabaseProbe;
use Skrynya\Laravel\SystemInfo\Probes\MeilisearchProbe;
use Skrynya\Laravel\SystemInfo\Probes\RedisProbe;

it('checks a disposable real PostgreSQL server', function (): void {
    $host = getenv('SYSTEM_INFO_TEST_PGSQL_HOST');
    if (! is_string($host) || $host === '') {
        $this->markTestSkipped('Explicit isolated PostgreSQL service required.');
    }
    config([
        'system_info.database.enabled' => true,
        'system_info.database.connection' => 'system_info_test',
        'database.connections.system_info_test' => [
            'driver' => 'pgsql', 'host' => $host, 'port' => 5432, 'database' => 'system_info_test',
            'username' => 'system_info_test', 'password' => 'system-info-test-only', 'charset' => 'utf8',
        ],
    ]);
    $info = app(DatabaseProbe::class)->check();
    expect($info->status)->toBe(ServiceStatus::Connected)
        ->and($info->driver)->toBe('pgsql')
        ->and($info->version)->not->toBeNull()
        ->and($info->sizeBytes)->toBeGreaterThan(0);
});

it('pings a disposable real Redis server', function (): void {
    $host = getenv('SYSTEM_INFO_TEST_REDIS_HOST');
    if (! is_string($host) || $host === '' || ! extension_loaded('redis')) {
        $this->markTestSkipped('Explicit isolated Redis service and Redis extension required.');
    }
    config([
        'system_info.redis.enabled' => true,
        'system_info.redis.connection' => 'system_info_test',
        'database.redis.client' => 'phpredis',
        'database.redis.system_info_test' => ['host' => $host, 'port' => 6379, 'database' => 0, 'timeout' => 2, 'read_timeout' => 2],
    ]);
    expect(app(RedisProbe::class)->check()->status)->toBe(ServiceStatus::Connected);
});

it('checks a disposable real Meilisearch server and an uncreated index without mutating it', function (): void {
    $host = getenv('SYSTEM_INFO_TEST_MEILI_HOST');
    $key = getenv('SYSTEM_INFO_TEST_MEILI_KEY');
    if (! is_string($host) || $host === '' || ! is_string($key) || $key === '') {
        $this->markTestSkipped('Explicit isolated Meilisearch service required.');
    }
    $probe = new MeilisearchProbe(new Client($host, $key, new HttpClient(['connect_timeout' => 2, 'timeout' => 5])));
    $info = $probe->inspect('system-info-missing-'.bin2hex(random_bytes(8)));
    expect($info->service->status)->toBe(ServiceStatus::Connected)
        ->and($info->service->version)->not->toBeNull()
        ->and($info->index?->status)->toBe(IndexStatus::Missing)
        ->and($info->index?->documents)->toBeNull();
});
