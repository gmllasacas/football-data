<?php

use App\Infrastructure\Persistence\Eloquent\Models\Permission;
use App\Infrastructure\Persistence\Eloquent\Models\Role;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

test('siembra permisos, roles admin y viewer, y usuarios por defecto de forma idempotente y con contraseñas hasheadas', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $adminRole = Role::where('slug', 'admin')->first();
    $viewerRole = Role::where('slug', 'viewer')->first();

    expect($adminRole)->not->toBeNull()
        ->and($adminRole->is_system)->toBeTrue()
        ->and($viewerRole)->not->toBeNull()
        ->and($viewerRole->is_system)->toBeTrue()
        ->and(Role::whereIn('slug', ['admin', 'viewer'])->count())->toBe(2);

    $expectedPermissionCount = Permission::count();
    expect($expectedPermissionCount)->toBeGreaterThanOrEqual(15)
        ->and($adminRole->permissions()->count())->toBe($expectedPermissionCount);

    $viewerPermissions = $viewerRole->permissions()
        ->get()
        ->map(fn (Permission $permission) => "{$permission->action}:{$permission->subject}")
        ->sort()
        ->values()
        ->all();

    expect($viewerPermissions)->toBe([
        'read:Competition',
        'read:Player',
        'read:Team',
    ]);

    $adminUser = User::where('email', 'admin@football.local')->first();
    $viewerUser = User::where('email', 'viewer@football.local')->first();

    expect($adminUser)->not->toBeNull()
        ->and($adminUser->role_id)->toBe($adminRole->id)
        ->and($adminUser->is_active)->toBeTrue()
        ->and($adminUser->password)->not->toBe('Admin123!')
        ->and(Hash::check('Admin123!', $adminUser->password))->toBeTrue()
        ->and($viewerUser)->not->toBeNull()
        ->and($viewerUser->role_id)->toBe($viewerRole->id)
        ->and($viewerUser->is_active)->toBeTrue()
        ->and($viewerUser->password)->not->toBe('Viewer123!')
        ->and(Hash::check('Viewer123!', $viewerUser->password))->toBeTrue()
        ->and(User::whereIn('email', ['admin@football.local', 'viewer@football.local'])->count())->toBe(2);
});
