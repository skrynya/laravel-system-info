<?php

namespace Skrynya\Laravel\SystemInfo\Data;

final readonly class LaravelRuntimeInfo
{
    public function __construct(
        public ?string $cacheStore,
        public ?string $sessionDriver,
        public ?string $queueConnection,
        public ?string $broadcastConnection,
        public bool $configurationCached,
        public bool $routesCached,
        public bool $eventsCached,
    ) {}
}
