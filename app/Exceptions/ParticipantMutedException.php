<?php

namespace App\Exceptions;

class ParticipantMutedException extends DomainException
{
    public function __construct(string $message = 'You have been muted by the host and cannot send messages.')
    {
        parent::__construct($message, 403, 'PARTICIPANT_MUTED');
    }
}
