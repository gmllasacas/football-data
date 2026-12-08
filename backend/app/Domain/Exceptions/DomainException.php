<?php

namespace App\Domain\Exceptions;

use RuntimeException;

abstract class DomainException extends RuntimeException
{
    abstract public function errorCode(): string;

    abstract public function statusCode(): int;

    public function details(): mixed
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function meta(): array
    {
        return [];
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return [];
    }
}
