<?php

namespace Skrynya\Laravel\SystemInfo;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Skrynya\Laravel\SystemInfo\Data\SystemSnapshot;
use Skrynya\Laravel\SystemInfo\Probes\DatabaseProbe;

final readonly class SystemInfo
{
    public function __construct(
        private RuntimeDiagnostics $runtime,
        private DatabaseProbe $database,
        private ServiceProbeRegistry $services,
    ) {}

    /** Call explicitly from an authorized controller, command or monitoring task. */
    public function snapshot(?Request $request = null, ?string $applicationVersion = null): SystemSnapshot
    {
        return new SystemSnapshot(
            Date::now()->toDateTimeImmutable(),
            $this->runtime->application($applicationVersion),
            $this->runtime->server($request),
            $this->runtime->php(),
            $this->database->check(),
            $this->runtime->storage(),
            $this->runtime->laravel(),
            $this->services->collect(),
        );
    }
}
