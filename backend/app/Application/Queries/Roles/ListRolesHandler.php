<?php

namespace App\Application\Queries\Roles;

use App\Domain\Ports\RoleRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListRolesHandler
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function handle(array $filters, int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        return $this->roles->paginate($filters, $perPage, $page);
    }
}
