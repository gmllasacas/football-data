<?php

namespace App\Domain\Exceptions;

class InactiveUserException extends DomainException
{
    public function __construct(string $message = 'Tu usuario se encuentra desactivado.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'USER_INACTIVE';
    }

    public function statusCode(): int
    {
        return 403;
    }
}
