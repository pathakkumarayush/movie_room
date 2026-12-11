<?php

namespace App\Exceptions;

class UnauthorizedRoomActionException extends DomainException
{
    public function __construct(string $message = 'You are not authorized to perform this room action.')
    {
        parent::__construct($message, 403, 'UNAUTHORIZED_ROOM_ACTION');
    }
}
