<?php

namespace Database\Seeders;

use App\Infrastructure\Persistence\Eloquent\Models\Permission;
use App\Infrastructure\Persistence\Eloquent\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Role::updateOrCreate(
            ['slug' => 'admin'],
            [
                'name' => 'Administrador',
                'description' => 'Acceso completo al sistema, importación de ligas y gestión ACL',
                'is_system' => true,
            ]
        );

        $admin->permissions()->sync(Permission::pluck('id')->all());

        $viewer = Role::updateOrCreate(
            ['slug' => 'viewer'],
            [
                'name' => 'Solo consulta',
                'description' => 'Acceso de solo lectura sobre competiciones, equipos y jugadores guardados',
                'is_system' => true,
            ]
        );

        $viewerPermissionIds = Permission::query()
            ->where('action', 'read')
            ->whereIn('subject', ['Competition', 'Team', 'Player'])
            ->pluck('id')
            ->all();

        $viewer->permissions()->sync($viewerPermissionIds);
    }
}
