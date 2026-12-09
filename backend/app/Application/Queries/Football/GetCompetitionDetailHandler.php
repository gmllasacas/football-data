<?php

namespace App\Application\Queries\Football;

use App\Application\Commands\Football\ImportCompetitionHandler;
use App\Application\Jobs\ImportCompetitionJob;
use App\Application\Support\PermissionChecker;
use App\Domain\Events\CompetitionImportQueued;
use App\Domain\Exceptions\BusinessRuleViolationException;
use App\Domain\Exceptions\ExternalServiceErrorException;
use App\Domain\Exceptions\ExternalServiceUnavailableException;
use App\Domain\Exceptions\RateLimitExceededException;
use App\Domain\Exceptions\UnauthorizedDomainActionException;
use App\Domain\Ports\CompetitionRepositoryInterface;
use App\Domain\Ports\ImportJobRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Competition;
use App\Infrastructure\Persistence\Eloquent\Models\User;

class GetCompetitionDetailHandler
{
    public function __construct(
        private readonly CompetitionRepositoryInterface $competitions,
        private readonly ImportCompetitionHandler $importer,
        private readonly ImportJobRepositoryInterface $importJobs,
        private readonly PermissionChecker $permissions,
    ) {}

    /**
     * @return array{competition: Competition, meta: array<string, mixed>}
     */
    public function handle(User $user, string $rawCode, bool $refresh = false): array
    {
        if (! preg_match('/^[A-Za-z0-9]{2,10}$/', $rawCode)) {
            throw new BusinessRuleViolationException(
                message: 'El código de competición debe ser alfanumérico de 2 a 10 caracteres.',
                details: ['competition_id' => ['Formato de código de competición inválido.']],
            );
        }

        $code = strtoupper($rawCode);
        $local = $this->competitions->findByCodeWithTeams($code);
        $isImported = $local !== null && ($local->last_synced_at !== null || $local->teams->isNotEmpty());

        if ($isImported && ! $refresh) {
            return [
                'competition' => $local,
                'meta' => [
                    'source' => 'database',
                ],
            ];
        }

        if (! $this->permissions->allows($user, 'import', 'Competition')) {
            throw new UnauthorizedDomainActionException('No tienes permiso para importar o refrescar competiciones.');
        }

        try {
            $imported = $this->importer->handle($code, $user->id);

            return [
                'competition' => $imported,
                'meta' => [
                    'source' => 'upstream',
                ],
            ];
        } catch (RateLimitExceededException $e) {
            $importJob = $this->importJobs->create([
                'competition_code' => $code,
                'requested_by_user_id' => $user->id,
                'status' => 'queued',
                'attempts' => 0,
                'available_at' => now()->addSeconds($e->retryAfter),
            ]);

            ImportCompetitionJob::dispatch($code, $user->id, $importJob->id)
                ->delay($e->retryAfter);

            CompetitionImportQueued::dispatch($code, $importJob->id, $e->retryAfter, $user->id);

            if ($isImported && $local !== null) {
                return [
                    'competition' => $local,
                    'meta' => [
                        'source' => 'database_fallback',
                        'refresh_queued' => true,
                        'retry_after' => $e->retryAfter,
                    ],
                ];
            }

            throw new RateLimitExceededException(
                message: $e->getMessage(),
                retryAfter: $e->retryAfter,
                queued: true,
                competitionCode: $code,
            );
        } catch (ExternalServiceErrorException|ExternalServiceUnavailableException $e) {
            if ($isImported && $local !== null) {
                return [
                    'competition' => $local,
                    'meta' => [
                        'source' => 'database_fallback',
                        'upstream_warning' => $e->getMessage(),
                    ],
                ];
            }

            throw $e;
        }
    }
}
