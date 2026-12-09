<?php

namespace App\Application\Commands\Roles;

use App\Domain\Exceptions\BusinessRuleViolationException;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Ports\RoleRepositoryInterface;

class DeleteRoleHandler
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
    ) {}

    public function handle(int $roleId): void
    {
        $role = $this->roles->findById($roleId);

        if ($role === null) {
            throw new ResourceNotFoundException('El rol solicitado no existe.');
        }

        if ($role->is_system) {
            throw new BusinessRuleViolationException('No se puede eliminar un rol del sistema.');
        }

        if ($role->users()->exists()) {
            throw new BusinessRuleViolationException('No se puede eliminar un rol que tiene usuarios asignados.');
        }

        $this->roles->delete($role);
    }
}
