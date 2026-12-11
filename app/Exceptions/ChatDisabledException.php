<?php

namespace App\Exceptions;

class ChatDisabledException extends DomainException
{
    public function __construct(string $message = 'Chat is currently disabled by the host.')
    {
        parent::__construct($message, 403, 'CHAT_DISABLED');
    }
}
