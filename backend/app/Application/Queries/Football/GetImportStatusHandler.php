<?php

namespace App\Application\Queries\Football;

use App\Domain\Exceptions\BusinessRuleViolationException;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Ports\ImportJobRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\ImportJob;

class GetImportStatusHandler
{
    public function __construct(
        private readonly ImportJobRepositoryInterface $importJobs,
    ) {}

    public function handle(string $rawCode): ImportJob
    {
        if (! preg_match('/^[A-Za-z0-9]{2,10}$/', $rawCode)) {
            throw new BusinessRuleViolationException(
                message: 'El código de competición debe ser alfanumérico de 2 a 10 caracteres.',
                details: ['competition_id' => ['Formato de código de competición inválido.']],
            );
        }

        $importJob = $this->importJobs->findLatestByCompetitionCode(strtoupper($rawCode));

        if ($importJob === null) {
            throw new ResourceNotFoundException('No hay registros de importación en cola para esta competición.');
        }

        return $importJob;
    }
}
