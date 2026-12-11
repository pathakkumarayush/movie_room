<?php

namespace App\Exceptions;

class RoomAlreadyEndedException extends DomainException
{
    public function __construct(string $message = 'This movie room session has already ended.')
    {
        parent::__construct($message, 409, 'ROOM_ALREADY_ENDED');
    }
}
