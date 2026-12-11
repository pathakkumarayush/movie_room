<?php

namespace App\Enums;

enum PlaybackActionType: string
{
    case Play = 'play';
    case Pause = 'pause';
    case Stop = 'stop';
    case Seek = 'seek';
}
