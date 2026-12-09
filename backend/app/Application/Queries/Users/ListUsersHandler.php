<?php

namespace App\Application\Queries\Users;

use App\Domain\Ports\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListUsersHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function handle(array $filters, int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        return $this->users->paginate($filters, $perPage, $page);
    }
}
