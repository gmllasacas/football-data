<?php

namespace App\Domain\Exceptions;

class UnauthenticatedException extends DomainException
{
    public function __construct(string $message = 'Credenciales inválidas o sesión no autenticada.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'UNAUTHENTICATED';
    }

    public function statusCode(): int
    {
        return 401;
    }
}
