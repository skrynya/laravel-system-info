<?php

namespace Skrynya\Laravel\SystemInfo\Enums;

enum ServiceStatus: string
{
    case Connected = 'connected';
    case Unavailable = 'unavailable';
    case Disabled = 'disabled';
}
