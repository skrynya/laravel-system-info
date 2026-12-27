<?php

namespace Skrynya\Laravel\SystemInfo\Data;

final readonly class MeilisearchInfo
{
    public function __construct(public ServiceInfo $service, public ?IndexInfo $index = null) {}
}
