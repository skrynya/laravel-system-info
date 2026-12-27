<?php

namespace Skrynya\Laravel\SystemInfo\Data;

use Skrynya\Laravel\SystemInfo\Enums\ServiceStatus;

final readonly class ServiceInfo
{
    public function __construct(public ServiceStatus $status, public ?string $version = null) {}
}
