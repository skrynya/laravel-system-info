<?php

namespace Skrynya\Laravel\SystemInfo\Probes;

use InvalidArgumentException;
use Meilisearch\Client;
use Meilisearch\Exceptions\ApiException;
use Skrynya\Laravel\SystemInfo\Contracts\ServiceProbe;
use Skrynya\Laravel\SystemInfo\Data\IndexInfo;
use Skrynya\Laravel\SystemInfo\Data\MeilisearchInfo;
use Skrynya\Laravel\SystemInfo\Data\ServiceInfo;
use Skrynya\Laravel\SystemInfo\Enums\IndexStatus;
use Skrynya\Laravel\SystemInfo\Enums\ServiceStatus;
use Throwable;

/** Optional module; requires an explicitly configured, server-side Meilisearch client. */
final readonly class MeilisearchProbe implements ServiceProbe
{
    public function __construct(private Client $client) {}

    public static function key(): string
    {
        return 'meilisearch';
    }

    public function check(): ServiceInfo
    {
        return $this->inspect()->service;
    }

    public function inspect(?string $index = null): MeilisearchInfo
    {
        if ($index !== null && ! preg_match('/\A[A-Za-z0-9_-]+\z/D', $index)) {
            throw new InvalidArgumentException('Invalid Meilisearch index UID.');
        }

        $status = ServiceStatus::Unavailable;
        try {
            if ($this->client->isHealthy()) {
                $status = ServiceStatus::Connected;
            }
        } catch (Throwable) {
            // A disconnected or misconfigured service is a diagnostic result.
        }

        if ($status !== ServiceStatus::Connected) {
            return new MeilisearchInfo(new ServiceInfo($status), $index === null ? null : new IndexInfo(IndexStatus::Unknown));
        }

        $version = null;
        try {
            $value = $this->client->version()['pkgVersion'] ?? null;
            if (is_string($value) && preg_match('/\Av?\d+\.\d+(?:\.\d+)?(?:[-+][A-Za-z0-9.-]+)*\z/D', $value)) {
                $version = $value;
            }
        } catch (Throwable) {
            // Some valid health/index keys cannot access server metadata.
        }

        return new MeilisearchInfo(new ServiceInfo($status, $version), $index === null ? null : $this->inspectIndex($index));
    }

    private function inspectIndex(string $index): IndexInfo
    {
        try {
            $stats = $this->client->index($index)->stats();
            $count = $stats['numberOfDocuments'] ?? null;
            $indexing = $stats['isIndexing'] ?? null;

            return new IndexInfo(
                IndexStatus::Ready,
                is_int($count) && $count >= 0 ? $count : null,
                is_bool($indexing) ? $indexing : null,
            );
        } catch (ApiException $error) {
            return new IndexInfo($error->errorCode === 'index_not_found' ? IndexStatus::Missing : IndexStatus::Unavailable);
        } catch (Throwable) {
            return new IndexInfo(IndexStatus::Unavailable);
        }
    }
}
