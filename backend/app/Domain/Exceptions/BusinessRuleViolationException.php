<?php

namespace App\Domain\Exceptions;

class BusinessRuleViolationException extends DomainException
{
    /**
     * @param  array<string, list<string>>|null  $details
     */
    public function __construct(
        string $message = 'La operación no cumple con las reglas de validación.',
        private readonly ?array $details = null,
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'VALIDATION_ERROR';
    }

    public function statusCode(): int
    {
        return 422;
    }

    public function details(): mixed
    {
        return $this->details;
    }
}
