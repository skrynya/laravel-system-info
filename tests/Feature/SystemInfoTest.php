<?php

use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Skrynya\Laravel\SystemInfo\Contracts\ServiceProbe;
use Skrynya\Laravel\SystemInfo\Data\ServiceInfo;
use Skrynya\Laravel\SystemInfo\Data\SystemSnapshot;
use Skrynya\Laravel\SystemInfo\Enums\ServiceStatus;
use Skrynya\Laravel\SystemInfo\Probes\DatabaseProbe;
use Skrynya\Laravel\SystemInfo\Probes\RedisProbe;
use Skrynya\Laravel\SystemInfo\SystemInfo;

class WorkingTestProbe implements ServiceProbe
{
    public static function key(): string
    {
        return 'example';
    }

    public function check(): ServiceInfo
    {
        return new ServiceInfo(ServiceStatus::Connected, '1.0');
    }
}

class FailingTestProbe implements ServiceProbe
{
    public static function key(): string
    {
        return 'broken';
    }

    public function check(): ServiceInfo
    {
        throw new RuntimeException('Private service exception: token super-secret');
    }
}

it('returns a typed, serializable snapshot without automatic network checks or secret configuration', function (): void {
    config([
        'app.name' => 'Example',
        'app.key' => 'PRIVATE-KEY-DO-NOT-EXPOSE',
        'app.url' => 'https://secret:password@example.test/path?token=private-token',
        'app.debug' => true,
        'system_info.version' => '2026.12.1',
        'database.connections.pgsql.password' => 'DATABASE-PASSWORD-DO-NOT-EXPOSE',
    ]);
    DB::shouldReceive('connection')->never();
    Redis::shouldReceive('connection')->never();

    $request = Request::create('/system-info', 'GET', [], [], [], ['SERVER_SOFTWARE' => 'Caddy', 'HTTP_AUTHORIZATION' => 'Bearer private-header']);
    $snapshot = app(SystemInfo::class)->snapshot($request, applicationVersion: '2026.12.2');

    expect($snapshot)->toBeInstanceOf(SystemSnapshot::class)
        ->and($snapshot->application->name)->toBe('Example')
        ->and($snapshot->application->version)->toBe('2026.12.2')
        ->and($snapshot->application->laravelVersion)->toBe(app()->version())
        ->and($snapshot->application->debug)->toBeTrue()
        ->and($snapshot->php->version)->toBe(PHP_VERSION)
        ->and($snapshot->php->sapi)->toBe(PHP_SAPI)
        ->and($snapshot->php->memoryUsageBytes)->toBeGreaterThan(0)
        ->and($snapshot->php->peakMemoryUsageBytes)->toBeGreaterThanOrEqual($snapshot->php->memoryUsageBytes)
        ->and($snapshot->server->webServer)->toBe('Caddy')
        ->and($snapshot->server->hostname)->toBeNull()
        ->and($snapshot->database->status)->toBe(ServiceStatus::Disabled)
        ->and($snapshot->service('redis')?->status)->toBe(ServiceStatus::Disabled)
        ->and($snapshot->runtime->cacheStore)->toBe('array')
        ->and($snapshot->runtime->sessionDriver)->toBe('array')
        ->and($snapshot->runtime->queueConnection)->toBe('sync');

    $json = json_encode($snapshot, JSON_THROW_ON_ERROR);
    expect(json_decode($json, true, flags: JSON_THROW_ON_ERROR)['checkedAt'])->toBe($snapshot->checkedAt->format(DATE_ATOM))
        ->and($json)->not->toContain('PRIVATE-KEY', 'DATABASE-PASSWORD', 'private-token', 'private-header', 'secret:password');
    expect(app(SystemInfo::class)->snapshot()->application->version)->toBe('2026.12.1');
    expect(app('router')->getRoutes()->getByName('system-info.index'))->toBeNull();
});

it('reports disk usage and handles absent storage paths without revealing them', function (): void {
    $snapshot = app(SystemInfo::class)->snapshot();
    expect($snapshot->storage->totalBytes)->toBeGreaterThan(0)
        ->and($snapshot->storage->freeBytes)->toBeGreaterThanOrEqual(0)
        ->and($snapshot->storage->usedBytes + $snapshot->storage->freeBytes)->toBe($snapshot->storage->totalBytes)
        ->and($snapshot->storage->usedPercentage)->toBeBetween(0, 100);

    config(['system_info.disk_path' => '/system-info-test/nonexistent-private-path', 'system_info.expose_hostname' => true]);
    $missing = app(SystemInfo::class)->snapshot();
    expect($missing->storage->totalBytes)->toBeNull()
        ->and($missing->storage->usedPercentage)->toBeNull()
        ->and($missing->server->hostname)->toBe(gethostname() ?: null)
        ->and(json_encode($missing))->not->toContain('nonexistent-private-path');
});

it('keeps other diagnostics available when a database fails and never returns its exception', function (): void {
    config(['system_info.database.enabled' => true, 'system_info.database.connection' => 'pgsql', 'database.connections.pgsql.driver' => 'pgsql']);
    DB::shouldReceive('connection')->once()->with('pgsql')->andThrow(new RuntimeException('postgres://private:password@private-host'));
    $snapshot = app(SystemInfo::class)->snapshot();
    expect($snapshot->database->status)->toBe(ServiceStatus::Unavailable)
        ->and($snapshot->database->driver)->toBe('pgsql')
        ->and($snapshot->database->version)->toBeNull()
        ->and($snapshot->php->version)->toBe(PHP_VERSION)
        ->and(json_encode($snapshot))->not->toContain('private:password', 'private-host');
});

it('distinguishes connection health from inaccessible database metadata', function (): void {
    config(['system_info.database.enabled' => true, 'system_info.database.connection' => 'pgsql']);
    $connection = Mockery::mock(Connection::class);
    $connection->shouldReceive('getDriverName')->once()->andReturn('pgsql');
    $connection->shouldReceive('selectOne')->once()->with('select 1 as alive')->andReturn((object) ['alive' => 1]);
    $connection->shouldReceive('getReadPdo')->once()->andThrow(new RuntimeException('restricted version'));
    $connection->shouldReceive('selectOne')->once()->with('select pg_database_size(current_database()) as bytes')->andThrow(new RuntimeException('restricted size'));
    DB::shouldReceive('connection')->once()->with('pgsql')->andReturn($connection);

    $info = app(DatabaseProbe::class)->check();
    expect($info->status)->toBe(ServiceStatus::Connected)
        ->and($info->version)->toBeNull()
        ->and($info->sizeBytes)->toBeNull();
});

it('only pings distinct configured Redis connections and handles failures', function (): void {
    config([
        'system_info.redis.enabled' => null,
        'cache.default' => 'custom-cache',
        'cache.stores.custom-cache' => ['driver' => 'redis', 'connection' => 'cache'],
        'queue.default' => 'custom-queue',
        'queue.connections.custom-queue' => ['driver' => 'redis', 'connection' => 'cache'],
        'session.driver' => 'redis',
        'session.connection' => 'sessions',
    ]);
    $cache = Mockery::mock();
    $sessions = Mockery::mock();
    $cache->shouldReceive('ping')->once()->andReturn('PONG');
    $sessions->shouldReceive('ping')->once()->andReturn(true);
    Redis::shouldReceive('connection')->once()->with('cache')->andReturn($cache);
    Redis::shouldReceive('connection')->once()->with('sessions')->andReturn($sessions);

    expect(app(RedisProbe::class)->check()->status)->toBe(ServiceStatus::Connected);

    config(['system_info.redis.enabled' => true, 'system_info.redis.connection' => 'private']);
    Redis::shouldReceive('connection')->once()->with('private')->andThrow(new RuntimeException('secret redis error'));
    expect(app(RedisProbe::class)->check()->status)->toBe(ServiceStatus::Unavailable);
});

it('auto-disables Redis without a configured Redis-backed driver', function (): void {
    config(['system_info.redis.enabled' => null]);
    Redis::shouldReceive('connection')->never();
    expect(app(RedisProbe::class)->check()->status)->toBe(ServiceStatus::Disabled);
});

it('supports explicit custom probes while isolating failures and validating unique identifiers', function (): void {
    config(['system_info.probes' => [WorkingTestProbe::class, FailingTestProbe::class]]);
    $snapshot = app(SystemInfo::class)->snapshot();
    expect($snapshot->service('example')?->status)->toBe(ServiceStatus::Connected)
        ->and($snapshot->service('example')?->version)->toBe('1.0')
        ->and($snapshot->service('broken')?->status)->toBe(ServiceStatus::Unavailable)
        ->and($snapshot->service('unknown'))->toBeNull()
        ->and(json_encode($snapshot))->not->toContain('super-secret');
    config(['system_info.probes' => [WorkingTestProbe::class, WorkingTestProbe::class]]);
    expect(fn () => app(SystemInfo::class)->snapshot())->toThrow(InvalidArgumentException::class);
    config(['system_info.probes' => [stdClass::class]]);
    expect(fn () => app(SystemInfo::class)->snapshot())->toThrow(InvalidArgumentException::class);
});
