<?php

namespace App\Domain\Exceptions;

class ExternalServiceUnavailableException extends DomainException
{
    public function __construct(string $message = 'El servicio externo football-data.org no está disponible.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'UPSTREAM_UNAVAILABLE';
    }

    public function statusCode(): int
    {
        return 503;
    }
}
