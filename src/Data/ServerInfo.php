<?php

namespace Skrynya\Laravel\SystemInfo\Data;

final readonly class ServerInfo
{
    public function __construct(
        public string $os,
        public string $kernel,
        public string $architecture,
        public ?string $webServer,
        public ?string $hostname,
    ) {}
}
