<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Ports\RoleRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Permission;
use App\Infrastructure\Persistence\Eloquent\Models\Role;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentRoleRepository implements RoleRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        $query = Role::query()
            ->with('permissions')
            ->withCount('users');

        if (! empty($filters['search'])) {
            $search = (string) $filters['search'];
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';

        return $query->orderBy('id', $sortDir)
            ->paginate(perPage: $perPage, page: $page);
    }

    public function findById(int $id): ?Role
    {
        return Role::query()->with('permissions')->withCount('users')->find($id);
    }

    public function findBySlug(string $slug): ?Role
    {
        return Role::query()->with('permissions')->withCount('users')->where('slug', $slug)->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Role
    {
        $role = Role::create($data);

        return $role->load('permissions')->loadCount('users');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Role $role, array $data): Role
    {
        $role->fill($data);
        $role->save();

        return $role->load('permissions')->loadCount('users');
    }

    public function delete(Role $role): void
    {
        $role->delete();
    }

    /**
     * @param  list<int>  $permissionIds
     */
    public function syncPermissions(Role $role, array $permissionIds): Role
    {
        $role->permissions()->sync($permissionIds);

        return $role->load('permissions')->loadCount('users');
    }

    /**
     * @return Collection<int, Permission>
     */
    public function allPermissions(): Collection
    {
        return Permission::query()->orderBy('subject')->orderBy('action')->get();
    }
}
