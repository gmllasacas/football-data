<?php

namespace App\Application\Jobs;

use App\Application\Commands\Football\ImportCompetitionHandler;
use App\Domain\Events\CompetitionImportFailed;
use App\Domain\Exceptions\RateLimitExceededException;
use App\Domain\Ports\ImportJobRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\ImportJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ImportCompetitionJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        public readonly string $competitionCode,
        public readonly ?int $userId = null,
        public readonly ?int $importJobId = null,
    ) {}

    public function handle(
        ImportCompetitionHandler $handler,
        ImportJobRepositoryInterface $importJobs,
    ): void {
        $record = $this->importJobId !== null ? ImportJob::find($this->importJobId) : null;

        if ($record !== null) {
            $importJobs->update($record, [
                'status' => 'processing',
                'attempts' => $record->attempts + 1,
                'error_message' => null,
            ]);
        }

        try {
            $handler->handle($this->competitionCode, $this->userId);

            if ($record !== null) {
                $importJobs->update($record, [
                    'status' => 'completed',
                    'finished_at' => now(),
                ]);
            }
        } catch (RateLimitExceededException $e) {
            if ($record !== null) {
                $importJobs->update($record, [
                    'status' => 'queued',
                    'available_at' => now()->addSeconds($e->retryAfter),
                    'error_message' => $e->getMessage(),
                ]);
            }

            if ($this->job !== null) {
                $this->release($e->retryAfter);

                return;
            }

            throw $e;
        } catch (Throwable $e) {
            if ($record !== null) {
                $importJobs->update($record, [
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'finished_at' => now(),
                ]);
            }

            CompetitionImportFailed::dispatch($this->competitionCode, $e->getMessage(), $this->importJobId);

            throw $e;
        }
    }
}
