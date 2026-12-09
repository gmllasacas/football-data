<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Ports\ImportJobRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\ImportJob;

class EloquentImportJobRepository implements ImportJobRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ImportJob
    {
        return ImportJob::create($data);
    }

    public function findLatestByCompetitionCode(string $code): ?ImportJob
    {
        return ImportJob::query()
            ->where('competition_code', strtoupper($code))
            ->latest('id')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ImportJob $importJob, array $data): ImportJob
    {
        $importJob->fill($data);
        $importJob->save();

        return $importJob;
    }
}
