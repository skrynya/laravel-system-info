<?php

namespace Skrynya\Laravel\SystemInfo\Data;

use DateTimeImmutable;
use JsonSerializable;

final readonly class SystemSnapshot implements JsonSerializable
{
    /** @param array<string, ServiceInfo> $services */
    public function __construct(
        public DateTimeImmutable $checkedAt,
        public ApplicationInfo $application,
        public ServerInfo $server,
        public PhpInfo $php,
        public DatabaseInfo $database,
        public StorageInfo $storage,
        public LaravelRuntimeInfo $runtime,
        public array $services,
    ) {}

    public function service(string $key): ?ServiceInfo
    {
        return $this->services[$key] ?? null;
    }

    public function jsonSerialize(): array
    {
        return [
            'checkedAt' => $this->checkedAt->format(DATE_ATOM),
            'application' => $this->application,
            'server' => $this->server,
            'php' => $this->php,
            'database' => $this->database,
            'storage' => $this->storage,
            'runtime' => $this->runtime,
            'services' => (object) $this->services,
        ];
    }
}
