<?php

namespace App\Exceptions;

class RoomNotFoundException extends DomainException
{
    public function __construct(string $message = 'The requested movie room could not be found.')
    {
        parent::__construct($message, 404, 'ROOM_NOT_FOUND');
    }
}
