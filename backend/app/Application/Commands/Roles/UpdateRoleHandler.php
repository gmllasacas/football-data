<?php

namespace App\Application\Commands\Roles;

use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Ports\RoleRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Role;

class UpdateRoleHandler
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(int $roleId, array $data): Role
    {
        $role = $this->roles->findById($roleId);

        if ($role === null) {
            throw new ResourceNotFoundException('El rol solicitado no existe.');
        }

        $payload = array_filter([
            'name' => $data['name'] ?? null,
            'description' => array_key_exists('description', $data) ? $data['description'] : null,
            'slug' => (! $role->is_system && ! empty($data['slug'])) ? $data['slug'] : null,
        ], static fn (mixed $value): bool => $value !== null);

        return $this->roles->update($role, $payload);
    }
}
