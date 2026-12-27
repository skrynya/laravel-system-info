<?php

namespace Skrynya\Laravel\SystemInfo\Enums;

enum IndexStatus: string
{
    case Ready = 'ready';
    case Missing = 'index_missing';
    case Unavailable = 'unavailable';
    case Unknown = 'unknown';
}
