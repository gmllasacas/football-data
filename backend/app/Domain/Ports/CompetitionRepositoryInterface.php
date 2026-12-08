<?php

namespace App\Domain\Ports;

use App\Infrastructure\Persistence\Eloquent\Models\Competition;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CompetitionRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 15, int $page = 1): LengthAwarePaginator;

    public function findByCode(string $code): ?Competition;

    public function findByCodeWithTeams(string $code): ?Competition;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertByCode(string $code, array $attributes): Competition;

    /**
     * @param  list<array<string, mixed>>  $competitions
     */
    public function syncManyBaseMetadata(array $competitions): void;
}
