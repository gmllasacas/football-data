<?php

namespace App\Application\Commands\Roles;

use App\Domain\Ports\RoleRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Role;

class CreateRoleHandler
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Role
    {
        $role = $this->roles->create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'is_system' => false,
        ]);

        if (! empty($data['permission_ids'])) {
            $role = $this->roles->syncPermissions($role, array_map('intval', $data['permission_ids']));
        }

        return $role;
    }
}
