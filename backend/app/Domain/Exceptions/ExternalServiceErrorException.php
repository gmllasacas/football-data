<?php

namespace App\Domain\Exceptions;

class ExternalServiceErrorException extends DomainException
{
    public function __construct(string $message = 'Error al procesar la respuesta de football-data.org.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'UPSTREAM_ERROR';
    }

    public function statusCode(): int
    {
        return 502;
    }
}
