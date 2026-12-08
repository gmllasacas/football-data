<?php

namespace App\Domain\Ports;

use App\Infrastructure\Persistence\Eloquent\Models\Player;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PlayerRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 15, int $page = 1): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertByExternalId(int $externalId, array $attributes): Player;
}
