<?php

namespace App\Infrastructure\Auth;

use App\Infrastructure\Persistence\Eloquent\Models\Role;
use App\Infrastructure\Persistence\Eloquent\Models\User;

class CaslAbilityMapper
{
    /**
     * @return list<array{action: string, subject: string}>
     */
    public function mapForUser(User $user): array
    {
        if ($user->relationLoaded('role')) {
            return $this->mapForRole($user->getRelation('role'));
        }

        if ($user->role_id === null) {
            return [];
        }

        $user->loadMissing('role.permissions');

        return $this->mapForRole($user->role);
    }

    /**
     * @return list<array{action: string, subject: string}>
     */
    public function mapForRole(?Role $role): array
    {
        if ($role === null) {
            return [];
        }

        $rules = [];
        $seen = [];

        if ($role->slug === 'admin') {
            $rules[] = ['action' => 'manage', 'subject' => 'all'];
            $seen['manage:all'] = true;
        }

        foreach ($role->permissions as $permission) {
            $key = "{$permission->action}:{$permission->subject}";

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $rules[] = [
                'action' => $permission->action,
                'subject' => $permission->subject,
            ];
        }

        return $rules;
    }
}
