<?php

namespace App\Domain\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CompetitionImportFailed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $competitionCode,
        public readonly string $reason,
        public readonly ?int $importJobId = null,
    ) {}
}
