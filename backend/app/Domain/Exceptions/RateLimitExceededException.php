<?php

namespace App\Domain\Exceptions;

class RateLimitExceededException extends DomainException
{
    public function __construct(
        string $message = 'Se alcanzó el límite de peticiones a football-data.org.',
        public readonly int $retryAfter = 60,
        public readonly bool $queued = false,
        public readonly ?string $competitionCode = null,
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'RATE_LIMIT_EXCEEDED';
    }

    public function statusCode(): int
    {
        return 429;
    }

    /**
     * @return array<string, mixed>
     */
    public function meta(): array
    {
        return array_filter([
            'retry_after' => $this->retryAfter,
            'queued' => $this->queued,
            'competition_code' => $this->competitionCode,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return [
            'Retry-After' => (string) max(1, $this->retryAfter),
        ];
    }
}
