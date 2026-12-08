<?php

namespace Database\Seeders;

use App\Infrastructure\Persistence\Eloquent\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            ['action' => 'read', 'subject' => 'Competition', 'description' => 'Consultar competiciones'],
            ['action' => 'import', 'subject' => 'Competition', 'description' => 'Importar y refrescar ligas desde football-data.org'],
            ['action' => 'read', 'subject' => 'Team', 'description' => 'Consultar equipos guardados'],
            ['action' => 'read', 'subject' => 'Player', 'description' => 'Consultar jugadores guardados'],
            ['action' => 'read', 'subject' => 'User', 'description' => 'Listar y ver usuarios'],
            ['action' => 'create', 'subject' => 'User', 'description' => 'Crear usuarios'],
            ['action' => 'update', 'subject' => 'User', 'description' => 'Editar usuarios'],
            ['action' => 'deactivate', 'subject' => 'User', 'description' => 'Activar o desactivar usuarios'],
            ['action' => 'assign_role', 'subject' => 'User', 'description' => 'Asignar rol a usuarios'],
            ['action' => 'read', 'subject' => 'Role', 'description' => 'Listar y ver roles'],
            ['action' => 'create', 'subject' => 'Role', 'description' => 'Crear roles'],
            ['action' => 'update', 'subject' => 'Role', 'description' => 'Editar roles'],
            ['action' => 'delete', 'subject' => 'Role', 'description' => 'Eliminar roles personalizados'],
            ['action' => 'assign_permissions', 'subject' => 'Role', 'description' => 'Asignar permisos a roles'],
            ['action' => 'read', 'subject' => 'Permission', 'description' => 'Consultar catálogo de permisos'],
        ];

        foreach ($catalog as $item) {
            Permission::updateOrCreate(
                ['action' => $item['action'], 'subject' => $item['subject']],
                ['description' => $item['description']]
            );
        }
    }
}
