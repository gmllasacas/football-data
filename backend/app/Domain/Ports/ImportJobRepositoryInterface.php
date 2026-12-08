<?php

namespace App\Domain\Ports;

use App\Infrastructure\Persistence\Eloquent\Models\ImportJob;

interface ImportJobRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ImportJob;

    public function findLatestByCompetitionCode(string $code): ?ImportJob;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ImportJob $importJob, array $data): ImportJob;
}
