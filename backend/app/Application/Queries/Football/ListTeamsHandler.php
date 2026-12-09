<?php

namespace App\Application\Queries\Football;

use App\Domain\Ports\TeamRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListTeamsHandler
{
    public function __construct(
        private readonly TeamRepositoryInterface $teams,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function handle(array $filters, int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        return $this->teams->paginate($filters, $perPage, $page);
    }
}
