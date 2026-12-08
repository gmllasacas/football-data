<?php

use App\Domain\Events\UserDeactivated;
use App\Domain\Events\UserRoleUpdated;
use App\Infrastructure\Persistence\Eloquent\Models\Permission;
use App\Infrastructure\Persistence\Eloquent\Models\Role;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    app(ClientRepository::class)->createPersonalAccessGrantClient('Football Data SPA', 'users');
});

test('permite al admin listar, buscar, filtrar, crear, editar, asignar rol y cambiar estado de usuarios', function () {
    Event::fake([UserDeactivated::class, UserRoleUpdated::class]);

    $admin = User::where('email', 'admin@football.local')->firstOrFail();
    $viewerRole = Role::where('slug', 'viewer')->firstOrFail();
    $adminRole = Role::where('slug', 'admin')->firstOrFail();

    Passport::actingAs($admin);

    $this->get('/users?search=viewer&is_active=1')
        ->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'viewer@football.local');

    $created = $this->post('/users', [
        'name' => 'Nuevo Operador',
        'email' => 'operador@football.local',
        'password' => 'Operador123!',
        'role_id' => $viewerRole->id,
        'is_active' => true,
    ]);

    $created->assertStatus(201)
        ->assertJsonPath('data.email', 'operador@football.local')
        ->assertJsonPath('data.role.slug', 'viewer');

    $newUserId = $created->json('data.id');
    $newUser = User::findOrFail($newUserId);
    expect(Hash::check('Operador123!', $newUser->password))->toBeTrue();

    $this->get("/users/{$newUserId}")
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Nuevo Operador');

    $this->put("/users/{$newUserId}", [
        'name' => 'Operador Actualizado',
        'email' => 'operador@football.local',
    ])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Operador Actualizado');

    $this->patch("/users/{$newUserId}/role", [
        'role_id' => $adminRole->id,
    ])
        ->assertStatus(200)
        ->assertJsonPath('data.role.slug', 'admin');

    Event::assertDispatched(UserRoleUpdated::class, fn (UserRoleUpdated $event) => $event->userId === $newUserId && $event->roleId === $adminRole->id);

    $this->patch("/users/{$newUserId}/status", [
        'is_active' => false,
    ])
        ->assertStatus(200)
        ->assertJsonPath('data.is_active', false);

    Event::assertDispatched(UserDeactivated::class, fn (UserDeactivated $event) => $event->userId === $newUserId);
});

test('permite al admin listar permisos y crear, editar, sincronizar permisos y eliminar roles personalizados', function () {
    $admin = User::where('email', 'admin@football.local')->firstOrFail();
    Passport::actingAs($admin);

    $this->get('/permissions')
        ->assertStatus(200)
        ->assertJson(['success' => true]);

    $permissionIds = Permission::query()
        ->whereIn('subject', ['Competition', 'Team'])
        ->pluck('id')
        ->all();

    $createdRole = $this->post('/roles', [
        'name' => 'Importador',
        'slug' => 'importer',
        'description' => 'Puede importar competiciones y consultar equipos',
        'permission_ids' => $permissionIds,
    ]);

    $createdRole->assertStatus(201)
        ->assertJsonPath('data.slug', 'importer')
        ->assertJsonCount(count($permissionIds), 'data.permissions');

    $roleId = $createdRole->json('data.id');

    $this->get('/roles?search=importer')
        ->assertStatus(200)
        ->assertJsonCount(1, 'data');

    $this->get("/roles/{$roleId}")
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Importador');

    $this->put("/roles/{$roleId}", [
        'name' => 'Importador Senior',
        'description' => 'Descripción actualizada',
    ])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Importador Senior');

    $readPlayerPermission = Permission::where('action', 'read')->where('subject', 'Player')->firstOrFail();

    $this->put("/roles/{$roleId}/permissions", [
        'permission_ids' => [$readPlayerPermission->id],
    ])
        ->assertStatus(200)
        ->assertJsonCount(1, 'data.permissions')
        ->assertJsonPath('data.permissions.0.subject', 'Player');

    $this->delete("/roles/{$roleId}")
        ->assertStatus(200)
        ->assertJson(['success' => true]);

    expect(Role::find($roleId))->toBeNull();
});

test('bloquea con 422 la eliminación de roles del sistema o roles con usuarios asignados', function () {
    $admin = User::where('email', 'admin@football.local')->firstOrFail();
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    Passport::actingAs($admin);

    $this->delete("/roles/{$adminRole->id}")
        ->assertStatus(422)
        ->assertJson([
            'success' => false,
            'error' => ['code' => 'VALIDATION_ERROR'],
        ]);

    $customRole = Role::create([
        'name' => 'Temporal',
        'slug' => 'temp-role',
        'is_system' => false,
    ]);

    User::create([
        'name' => 'Asignado',
        'email' => 'assigned@football.local',
        'password' => 'Secret123!',
        'role_id' => $customRole->id,
        'is_active' => true,
    ]);

    $this->delete("/roles/{$customRole->id}")
        ->assertStatus(422)
        ->assertJson([
            'success' => false,
            'error' => ['code' => 'VALIDATION_ERROR'],
        ]);
});

test('rechaza con 403 FORBIDDEN al rol viewer en todos los endpoints de usuarios, roles y permisos', function () {
    $viewer = User::where('email', 'viewer@football.local')->firstOrFail();
    $admin = User::where('email', 'admin@football.local')->firstOrFail();
    $viewerRole = Role::where('slug', 'viewer')->firstOrFail();

    Passport::actingAs($viewer);

    $this->get('/users')->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->post('/users', [])->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->get("/users/{$admin->id}")->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->put("/users/{$admin->id}", [])->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->patch("/users/{$admin->id}/status", ['is_active' => false])->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->patch("/users/{$admin->id}/role", ['role_id' => $viewerRole->id])->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->get('/roles')->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->post('/roles', [])->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->get("/roles/{$viewerRole->id}")->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->put("/roles/{$viewerRole->id}", [])->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->put("/roles/{$viewerRole->id}/permissions", [])->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->delete("/roles/{$viewerRole->id}")->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->get('/permissions')->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
});

test('rechaza con 401 UNAUTHENTICATED las rutas de administración cuando no hay sesión', function () {
    $this->get('/users')->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
    $this->get('/roles')->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
    $this->get('/permissions')->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
});
