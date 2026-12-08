<?php

namespace App\Domain\Exceptions;

class UnauthorizedDomainActionException extends DomainException
{
    public function __construct(string $message = 'No tienes permiso para realizar esta acción.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'FORBIDDEN';
    }

    public function statusCode(): int
    {
        return 403;
    }
}
