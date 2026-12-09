<?php

namespace App\Application\Listeners;

use App\Domain\Events\CompetitionImported;
use App\Domain\Events\CompetitionImportFailed;
use App\Domain\Events\CompetitionImportQueued;
use Illuminate\Support\Facades\Log;

class LogFootballDomainEvents
{
    public function handleImported(CompetitionImported $event): void
    {
        Log::info('Competición importada correctamente', [
            'competition_code' => $event->competitionCode,
            'teams_count' => $event->teamsCount,
            'players_count' => $event->playersCount,
            'user_id' => $event->userId,
        ]);
    }

    public function handleQueued(CompetitionImportQueued $event): void
    {
        Log::warning('Importación encolada por límite de peticiones', [
            'competition_code' => $event->competitionCode,
            'import_job_id' => $event->importJobId,
            'retry_after' => $event->retryAfter,
            'user_id' => $event->userId,
        ]);
    }

    public function handleFailed(CompetitionImportFailed $event): void
    {
        Log::error('Fallo al importar competición', [
            'competition_code' => $event->competitionCode,
            'import_job_id' => $event->importJobId,
            'reason' => $event->reason,
        ]);
    }
}
