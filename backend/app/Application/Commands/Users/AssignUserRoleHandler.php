<?php

namespace App\Application\Commands\Users;

use App\Domain\Events\UserRoleUpdated;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Ports\RoleRepositoryInterface;
use App\Domain\Ports\UserRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\User;

class AssignUserRoleHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly RoleRepositoryInterface $roles,
    ) {}

    public function handle(int $userId, int $roleId): User
    {
        $user = $this->users->findById($userId);

        if ($user === null) {
            throw new ResourceNotFoundException('El usuario solicitado no existe.');
        }

        if ($this->roles->findById($roleId) === null) {
            throw new ResourceNotFoundException('El rol solicitado no existe.');
        }

        $updated = $this->users->update($user, ['role_id' => $roleId]);

        UserRoleUpdated::dispatch($updated->id, $roleId);

        return $updated;
    }
}
