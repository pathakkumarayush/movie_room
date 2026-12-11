<?php

namespace App\Exceptions;

class InvalidPlaybackActionException extends DomainException
{
    public function __construct(string $message = 'The requested playback action is invalid for the current state.')
    {
        parent::__construct($message, 422, 'INVALID_PLAYBACK_ACTION');
    }
}
