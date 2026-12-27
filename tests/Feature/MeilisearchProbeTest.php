<?php

use GuzzleHttp\Psr7\Response;
use Meilisearch\Client;
use Meilisearch\Endpoints\Indexes;
use Meilisearch\Exceptions\ApiException;
use Skrynya\Laravel\SystemInfo\Enums\IndexStatus;
use Skrynya\Laravel\SystemInfo\Enums\ServiceStatus;
use Skrynya\Laravel\SystemInfo\Probes\MeilisearchProbe;
use Skrynya\Laravel\SystemInfo\SystemInfo;

it('inspects health, version and an explicitly selected index without returning documents or secrets', function (): void {
    $client = Mockery::mock(Client::class);
    $index = Mockery::mock(Indexes::class);
    $client->shouldReceive('isHealthy')->once()->andReturn(true);
    $client->shouldReceive('version')->once()->andReturn(['pkgVersion' => '1.60.2', 'secret' => 'private-token']);
    $client->shouldReceive('index')->once()->with('items')->andReturn($index);
    $index->shouldReceive('stats')->once()->andReturn(['numberOfDocuments' => 0, 'isIndexing' => true, 'fieldDistribution' => ['private-document' => 2]]);
    $info = (new MeilisearchProbe($client))->inspect('items');
    expect($info->service->status)->toBe(ServiceStatus::Connected)
        ->and($info->service->version)->toBe('1.60.2')
        ->and($info->index?->status)->toBe(IndexStatus::Ready)
        ->and($info->index?->documents)->toBe(0)
        ->and($info->index?->indexing)->toBeTrue()
        ->and(json_encode($info))->not->toContain('private-token', 'private-document');
});

it('distinguishes missing indexes from an inaccessible service or metadata', function (): void {
    $client = Mockery::mock(Client::class);
    $index = Mockery::mock(Indexes::class);
    $client->shouldReceive('isHealthy')->once()->andReturn(true);
    $client->shouldReceive('version')->once()->andThrow(new RuntimeException('private-version-error'));
    $client->shouldReceive('index')->once()->with('missing')->andReturn($index);
    $index->shouldReceive('stats')->once()->andThrow(new ApiException(new Response(404), ['code' => 'index_not_found', 'message' => 'secret']));
    $info = (new MeilisearchProbe($client))->inspect('missing');
    expect($info->service->status)->toBe(ServiceStatus::Connected)
        ->and($info->service->version)->toBeNull()
        ->and($info->index?->status)->toBe(IndexStatus::Missing)
        ->and($info->index?->documents)->toBeNull();

    $offline = Mockery::mock(Client::class);
    $offline->shouldReceive('isHealthy')->once()->andThrow(new RuntimeException('private-connection-error'));
    $offline->shouldReceive('version')->never();
    $offline->shouldReceive('index')->never();
    $result = (new MeilisearchProbe($offline))->inspect('items');
    expect($result->service->status)->toBe(ServiceStatus::Unavailable)
        ->and($result->index?->status)->toBe(IndexStatus::Unknown)
        ->and(json_encode($result))->not->toContain('private-connection-error');
});

it('can register the optional generic service probe without querying an index', function (): void {
    $client = Mockery::mock(Client::class);
    $client->shouldReceive('isHealthy')->once()->andReturn(true);
    $client->shouldReceive('version')->once()->andReturn(['pkgVersion' => '1.60.2']);
    $client->shouldReceive('index')->never();
    $this->app->instance(Client::class, $client);
    config(['system_info.probes' => [MeilisearchProbe::class]]);
    $snapshot = app(SystemInfo::class)->snapshot();
    expect($snapshot->service('meilisearch')?->status)->toBe(ServiceStatus::Connected)
        ->and($snapshot->service('meilisearch')?->version)->toBe('1.60.2');
});

it('rejects invalid index identifiers before contacting the configured service', function (): void {
    $client = Mockery::mock(Client::class);
    $client->shouldReceive('isHealthy')->never();
    expect(fn () => (new MeilisearchProbe($client))->inspect('../keys'))->toThrow(InvalidArgumentException::class);
});
