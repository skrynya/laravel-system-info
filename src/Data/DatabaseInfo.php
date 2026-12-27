<?php

namespace Skrynya\Laravel\SystemInfo\Data;

use Skrynya\Laravel\SystemInfo\Enums\ServiceStatus;

final readonly class DatabaseInfo
{
    public function __construct(
        public ServiceStatus $status,
        public ?string $driver = null,
        public ?string $version = null,
        public ?int $sizeBytes = null,
    ) {}
}
