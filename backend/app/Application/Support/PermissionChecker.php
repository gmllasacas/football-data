<?php

namespace App\Application\Support;

use App\Infrastructure\Persistence\Eloquent\Models\User;

class PermissionChecker
{
    public function allows(User $user, string $action, string $subject): bool
    {
        $user->loadMissing('role.permissions');
        $role = $user->role;

        if ($role === null) {
            return false;
        }

        if ($role->slug === 'admin') {
            return true;
        }

        return $role->permissions->contains(
            static fn ($permission): bool => ($permission->action === $action && $permission->subject === $subject)
                || ($permission->action === 'manage' && $permission->subject === 'all')
        );
    }
}
