<?php

namespace App\Application\Commands\Roles;

use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Ports\RoleRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Role;

class SyncRolePermissionsHandler
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
    ) {}

    /**
     * @param  list<int>  $permissionIds
     */
    public function handle(int $roleId, array $permissionIds): Role
    {
        $role = $this->roles->findById($roleId);

        if ($role === null) {
            throw new ResourceNotFoundException('El rol solicitado no existe.');
        }

        return $this->roles->syncPermissions($role, array_map('intval', $permissionIds));
    }
}
