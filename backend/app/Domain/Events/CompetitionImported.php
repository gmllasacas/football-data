<?php

namespace App\Domain\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CompetitionImported
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $competitionCode,
        public readonly int $teamsCount,
        public readonly int $playersCount,
        public readonly ?int $userId = null,
    ) {}
}
