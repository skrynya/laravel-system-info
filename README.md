# Laravel System Info

[Українська версія](README.uk.md)

Typed, read-only diagnostics for Laravel applications, runtime, database, storage and configured services. No frontend, routes, migrations, scheduled tasks or automatic health checks. Suitable for an authorization-protected system information page or an application-owned monitoring task.


**Requirements:** PHP 8.3+, Laravel 12/13. PostgreSQL database size is supported; other PDO drivers still report connectivity and available server version metadata. The Meilisearch PHP SDK and Redis support are optional for their respective probes.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/skrynya/laravel-system-info.svg?style=flat-square)](https://packagist.org/packages/skrynya/laravel-system-info)
[![GitHub Tests Action Status](https://github.com/skrynya/laravel-system-info/actions/workflows/tests.yml/badge.svg)](https://github.com/skrynya/laravel-system-info/actions?query=workflow%3ATests+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/skrynya/laravel-system-info.svg?style=flat-square)](https://packagist.org/packages/skrynya/laravel-system-info)
## Installation

```bash
composer require skrynya/laravel-system-info
php artisan vendor:publish --tag=system-info-config
```

Laravel discovers the service provider automatically.

## Snapshot

Call the service explicitly from your own controller, command or task. Diagnostics are installation-wide: authorize access before returning the snapshot.

```php
use Illuminate\Http\Request;
use Skrynya\Laravel\SystemInfo\SystemInfo;

public function __invoke(Request $request, SystemInfo $systemInfo)
{
    // Check the application's global system-information permission here.
    $snapshot = $systemInfo->snapshot($request, applicationVersion: '2026.12.1');

    return response()->json($snapshot);
}
```

`SystemSnapshot` has readonly typed objects:

- `checkedAt`: timestamp, serialized in ISO 8601.
- `application`: application name, optional application version, Laravel version, environment, debug/maintenance state, timezone and locales.
- `server`: OS family, kernel, architecture, server software from the supplied request and optional hostname.
- `php`: PHP version and SAPI, memory usage/peak in bytes, memory/upload/POST limits, maximum execution time, OPcache and JIT state. Restricted metadata is unknown rather than invented.
- `database`: status, connection driver, server version and PostgreSQL database size in bytes.
- `storage`: total, free, used bytes, used percentage, storage/bootstrap-cache writability.
- `runtime`: cache store, session, queue and broadcast connections, configuration/routes/events cache state.
- `services`: keyed map of `ServiceInfo` results. Retrieve one with `$snapshot->service('redis')`.

Service statuses are `connected`, `unavailable` and `disabled`. Unknown/unavailable numeric metadata is `null`, not zero. A restricted database metadata query does not mark a responsive connection offline. Application-specific versioning, presentation, localization, permissions, task history and domain indexes remain the caller's responsibility.

## Configuration

```php
return [
    'version' => env('SYSTEM_INFO_VERSION'),
    'expose_hostname' => false,
    'database' => ['enabled' => true, 'connection' => null],
    'redis' => ['enabled' => null, 'connection' => null],
    'disk_path' => null,
    'probes' => [],
];
```

The database probe defaults to the application connection; set a named connection or disable it. Redis auto-detects active Redis-backed cache, session and queue connections, and pings each distinct connection. Set `redis.enabled` to true/false to override detection or `redis.connection` to check one named connection. The package uses the application's configured clients and their timeouts. Set suitable connection timeouts in the application. Storage capacity refers to the filesystem containing the configured local directory (by default Laravel's storage directory), not host or database-container capacity.

No SQL writes, shell commands, configuration dumps, raw exception messages, connection strings, passwords, API keys or request headers are returned by built-in probes. Hostname is opt-in. Only enable this feature for trusted operators; version and runtime metadata can still be sensitive. The library provides no authorization boundary.

## Optional Meilisearch module

Install the official PHP SDK only when using Meilisearch:

```bash
composer require meilisearch/meilisearch-php
```

Bind a configured `Meilisearch\Client` in your application container, with a server-side key and bounded HTTP timeouts. Do not include the key in the returned snapshot. Add the probe to the package configuration to include generic service health and version:

```php
'probes' => [
    \Skrynya\Laravel\SystemInfo\Probes\MeilisearchProbe::class,
],
```

Or inspect a specific, developer-selected index separately:

```php
use Skrynya\Laravel\SystemInfo\Probes\MeilisearchProbe;

$search = app(MeilisearchProbe::class)->inspect('items');

$search->service->status;
$search->service->version;
$search->index?->status; // ready, index_missing, unavailable, unknown
$search->index?->documents;
$search->index?->indexing;
```

Only health, version and selected index statistics are requested. An empty index differs from a missing index; a restricted metadata key may still report connected. Document values, field distributions, credentials and exception bodies are omitted. The core package does not install or contact Meilisearch by default.

## Custom service probes

Implement `ServiceProbe`, use a unique stable key, and register the class in the `probes` config. Laravel resolves dependencies via its container. A probe that fails to resolve or throws during its check is reported unavailable; other probes continue.

```php
use Skrynya\Laravel\SystemInfo\Contracts\ServiceProbe;
use Skrynya\Laravel\SystemInfo\Data\ServiceInfo;
use Skrynya\Laravel\SystemInfo\Enums\ServiceStatus;

final class ExampleProbe implements ServiceProbe
{
    public static function key(): string
    {
        return 'example';
    }

    public function check(): ServiceInfo
    {
        // Perform your bounded, read-only health check here.
        return new ServiceInfo(ServiceStatus::Connected, '1.0.0');
    }
}
```

Custom probes are trusted application code. Return only deliberately shareable metadata, never secrets or exception text.

## Development

```bash
composer install
composer lint
composer test
```

Mocked tests require no live services. Optional live tests require explicit disposable service configuration via `SYSTEM_INFO_TEST_PGSQL_HOST`, `SYSTEM_INFO_TEST_REDIS_HOST`, `SYSTEM_INFO_TEST_MEILI_HOST`, and `SYSTEM_INFO_TEST_MEILI_KEY`. PostgreSQL requires the database/user `system_info_test` and password `system-info-test-only`; services use their standard internal ports. Never point live tests at production. CI covers Laravel 12/13 on PHP 8.3–8.6.

MIT license.
