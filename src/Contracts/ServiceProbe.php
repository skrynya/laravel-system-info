<?php

namespace Skrynya\Laravel\SystemInfo\Contracts;

use Skrynya\Laravel\SystemInfo\Data\ServiceInfo;

interface ServiceProbe
{
    public static function key(): string;

    /** Return only explicitly public health and version metadata. */
    public function check(): ServiceInfo;
}
