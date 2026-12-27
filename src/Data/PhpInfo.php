<?php

namespace Skrynya\Laravel\SystemInfo\Data;

final readonly class PhpInfo
{
    public function __construct(
        public string $version,
        public string $sapi,
        public ?string $memoryLimit,
        public int $memoryUsageBytes,
        public int $peakMemoryUsageBytes,
        public ?int $maxExecutionTimeSeconds,
        public ?string $uploadMaxFilesize,
        public ?string $postMaxSize,
        public ?bool $opcacheEnabled,
        public ?bool $jitEnabled,
    ) {}
}
