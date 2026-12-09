<?php

namespace App\Application\Queries\Football;

use App\Domain\Ports\PlayerRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPlayersHandler
{
    public function __construct(
        private readonly PlayerRepositoryInterface $players,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function handle(array $filters, int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        return $this->players->paginate($filters, $perPage, $page);
    }
}
