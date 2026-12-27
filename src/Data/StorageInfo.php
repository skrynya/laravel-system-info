<?php

namespace Skrynya\Laravel\SystemInfo\Data;

final readonly class StorageInfo
{
    public function __construct(
        public ?int $totalBytes,
        public ?int $freeBytes,
        public ?int $usedBytes,
        public ?float $usedPercentage,
        public bool $storageWritable,
        public bool $bootstrapCacheWritable,
    ) {}
}
