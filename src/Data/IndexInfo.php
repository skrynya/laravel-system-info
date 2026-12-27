<?php

namespace Skrynya\Laravel\SystemInfo\Data;

use Skrynya\Laravel\SystemInfo\Enums\IndexStatus;

final readonly class IndexInfo
{
    public function __construct(
        public IndexStatus $status,
        public ?int $documents = null,
        public ?bool $indexing = null,
    ) {}
}
