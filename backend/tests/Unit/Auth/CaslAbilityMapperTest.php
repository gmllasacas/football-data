<?php

use App\Infrastructure\Auth\CaslAbilityMapper;
use App\Infrastructure\Persistence\Eloquent\Models\Permission;
use App\Infrastructure\Persistence\Eloquent\Models\Role;
use App\Infrastructure\Persistence\Eloquent\Models\User;

test('transforma los permisos de un rol viewer en reglas CASL válidas sin duplicados', function () {
    $mapper = new CaslAbilityMapper;

    $role = new Role([
        'name' => 'Solo consulta',
        'slug' => 'viewer',
        'is_system' => true,
    ]);

    $permissions = collect([
        new Permission(['action' => 'read', 'subject' => 'Competition']),
        new Permission(['action' => 'read', 'subject' => 'Team']),
        new Permission(['action' => 'read', 'subject' => 'Player']),
        new Permission(['action' => 'read', 'subject' => 'Team']),
    ]);

    $role->setRelation('permissions', $permissions);

    $user = new User(['name' => 'Consulta', 'email' => 'viewer@football.local']);
    $user->setRelation('role', $role);

    expect($mapper->mapForUser($user))->toBe([
        ['action' => 'read', 'subject' => 'Competition'],
        ['action' => 'read', 'subject' => 'Team'],
        ['action' => 'read', 'subject' => 'Player'],
    ]);
});

test('incluye manage all para el rol admin además de sus permisos explícitos', function () {
    $mapper = new CaslAbilityMapper;

    $role = new Role([
        'name' => 'Administrador',
        'slug' => 'admin',
        'is_system' => true,
    ]);

    $role->setRelation('permissions', collect([
        new Permission(['action' => 'read', 'subject' => 'Competition']),
        new Permission(['action' => 'import', 'subject' => 'Competition']),
    ]));

    $user = new User(['name' => 'Admin', 'email' => 'admin@football.local']);
    $user->setRelation('role', $role);

    expect($mapper->mapForUser($user))->toBe([
        ['action' => 'manage', 'subject' => 'all'],
        ['action' => 'read', 'subject' => 'Competition'],
        ['action' => 'import', 'subject' => 'Competition'],
    ]);
});

test('devuelve un arreglo vacío cuando el usuario no tiene rol asignado', function () {
    $mapper = new CaslAbilityMapper;
    $user = new User(['name' => 'Sin Rol', 'email' => 'norole@football.local']);

    expect($mapper->mapForUser($user))->toBe([]);
});
