<?php

namespace App\Application\Queries\Roles;

use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Ports\RoleRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Role;

class GetRoleHandler
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
    ) {}

    public function handle(int $roleId): Role
    {
        $role = $this->roles->findById($roleId);

        if ($role === null) {
            throw new ResourceNotFoundException('El rol solicitado no existe.');
        }

        return $role;
    }
}
