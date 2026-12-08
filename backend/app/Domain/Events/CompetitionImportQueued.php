<?php

namespace App\Domain\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CompetitionImportQueued
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $competitionCode,
        public readonly int $importJobId,
        public readonly int $retryAfter,
        public readonly ?int $userId = null,
    ) {}
}
