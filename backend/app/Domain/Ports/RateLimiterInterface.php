<?php

namespace App\Domain\Ports;

interface RateLimiterInterface
{
    /**
     * @return array{allowed: bool, remaining: int, retry_after: int}
     */
    public function attempt(string $key, int $maxAttempts = 10, int $decaySeconds = 60): array;

    public function remaining(string $key, int $maxAttempts = 10): int;

    public function retryAfter(string $key): int;

    public function reset(string $key): void;
}
