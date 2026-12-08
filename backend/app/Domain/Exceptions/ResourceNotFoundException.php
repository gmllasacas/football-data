<?php

namespace App\Domain\Exceptions;

class ResourceNotFoundException extends DomainException
{
    public function __construct(string $message = 'El recurso solicitado no existe.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'RESOURCE_NOT_FOUND';
    }

    public function statusCode(): int
    {
        return 404;
    }
}
