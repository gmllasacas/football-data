<?php

namespace App\Application\Queries\Roles;

use App\Domain\Ports\RoleRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Permission;
use Illuminate\Support\Collection;

class ListPermissionsHandler
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
    ) {}

    /**
     * @return Collection<int, Permission>
     */
    public function handle(): Collection
    {
        return $this->roles->allPermissions();
    }
}
