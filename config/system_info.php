<?php

return [
    'version' => env('SYSTEM_INFO_VERSION'),
    'expose_hostname' => false,
    'database' => ['enabled' => true, 'connection' => null],
    'redis' => ['enabled' => null, 'connection' => null],
    'disk_path' => null,
    // Trusted, explicitly configured class names implementing ServiceProbe.
    'probes' => [],
];
