<?php

namespace Skrynya\Laravel\SystemInfo\Data;

final readonly class ApplicationInfo
{
    public function __construct(
        public ?string $name,
        public ?string $version,
        public string $laravelVersion,
        public string $environment,
        public bool $debug,
        public bool $maintenance,
        public ?string $timezone,
        public string $locale,
        public ?string $fallbackLocale,
    ) {}
}
