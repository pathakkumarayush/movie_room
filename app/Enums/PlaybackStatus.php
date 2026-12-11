<?php

namespace App\Enums;

enum PlaybackStatus: string
{
    case Stopped = 'stopped';
    case Playing = 'playing';
    case Paused = 'paused';
}
