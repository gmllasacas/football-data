<?php

namespace App\Domain\Ports;

use App\Infrastructure\Persistence\Eloquent\Models\Team;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TeamRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 15, int $page = 1): LengthAwarePaginator;

    public function findByIdWithRelations(int $id): ?Team;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertByExternalId(int $externalId, array $attributes): Team;
}
