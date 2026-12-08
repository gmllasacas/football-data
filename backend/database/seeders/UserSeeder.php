<?php

namespace Database\Seeders;

use App\Infrastructure\Persistence\Eloquent\Models\Role;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $viewerRole = Role::where('slug', 'viewer')->firstOrFail();

        User::firstOrCreate(
            ['email' => 'admin@football.local'],
            [
                'name' => 'Administrador',
                'password' => 'Admin123!',
                'role_id' => $adminRole->id,
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'viewer@football.local'],
            [
                'name' => 'Usuario Consulta',
                'password' => 'Viewer123!',
                'role_id' => $viewerRole->id,
                'is_active' => true,
            ]
        );
    }
}
