<?php

use App\Infrastructure\Persistence\Eloquent\Models\Role;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Database\Seeders\DatabaseSeeder;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    app(ClientRepository::class)->createPersonalAccessGrantClient('Football Data SPA', 'users');
});

test('inicia sesión con credenciales válidas y entrega token Passport, perfil, rol y habilidades CASL', function () {
    $response = $this->post('/auth/login', [
        'email' => 'admin@football.local',
        'password' => 'Admin123!',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'access_token',
                'token_type',
                'expires_at',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'is_active',
                    'role' => ['id', 'name', 'slug'],
                ],
                'abilities' => [
                    ['action', 'subject'],
                ],
            ],
        ])
        ->assertJson([
            'success' => true,
            'data' => [
                'token_type' => 'Bearer',
                'user' => [
                    'email' => 'admin@football.local',
                    'is_active' => true,
                    'role' => [
                        'slug' => 'admin',
                    ],
                ],
            ],
        ]);

    expect($response->json('data.access_token'))->toBeString()->not->toBeEmpty()
        ->and($response->json('data.abilities'))->toContain(['action' => 'manage', 'subject' => 'all']);
});

test('valida el formato de correo y campos requeridos en el login devolviendo 422', function () {
    $this->post('/auth/login', [
        'email' => 'correo-invalido',
        'password' => '',
    ])
        ->assertStatus(422)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'VALIDATION_ERROR',
            ],
        ])
        ->assertJsonStructure([
            'error' => [
                'details' => ['email', 'password'],
            ],
        ]);
});

test('rechaza con 401 cuando las credenciales de login son incorrectas', function () {
    $this->post('/auth/login', [
        'email' => 'admin@football.local',
        'password' => 'ClaveIncorrecta999!',
    ])
        ->assertStatus(401)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'UNAUTHENTICATED',
            ],
        ]);
});

test('rechaza con 403 USER_INACTIVE cuando un usuario desactivado intenta iniciar sesión', function () {
    $viewerRole = Role::where('slug', 'viewer')->firstOrFail();

    User::create([
        'name' => 'Inactivo',
        'email' => 'inactive@football.local',
        'password' => 'Secret123!',
        'role_id' => $viewerRole->id,
        'is_active' => false,
    ]);

    $this->post('/auth/login', [
        'email' => 'inactive@football.local',
        'password' => 'Secret123!',
    ])
        ->assertStatus(403)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'USER_INACTIVE',
            ],
        ]);
});

test('devuelve el perfil actual y habilidades CASL en GET /auth/me con token válido y rechaza 401 sin token', function () {
    $this->get('/auth/me')
        ->assertStatus(401)
        ->assertJson([
            'success' => false,
            'error' => ['code' => 'UNAUTHENTICATED'],
        ]);

    $login = $this->post('/auth/login', [
        'email' => 'viewer@football.local',
        'password' => 'Viewer123!',
    ]);

    $token = $login->json('data.access_token');

    $this->withToken($token)
        ->get('/auth/me')
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'user' => [
                    'email' => 'viewer@football.local',
                    'role' => ['slug' => 'viewer'],
                ],
                'abilities' => [
                    ['action' => 'read', 'subject' => 'Competition'],
                    ['action' => 'read', 'subject' => 'Team'],
                    ['action' => 'read', 'subject' => 'Player'],
                ],
            ],
        ]);
});

test('revoca el token actual en POST /auth/logout e invalida su uso posterior', function () {
    $login = $this->post('/auth/login', [
        'email' => 'admin@football.local',
        'password' => 'Admin123!',
    ]);

    $token = $login->json('data.access_token');

    $this->withToken($token)
        ->post('/auth/logout')
        ->assertStatus(200)
        ->assertJson(['success' => true]);

    app('auth')->forgetGuards();

    $this->withToken($token)
        ->get('/auth/me')
        ->assertStatus(401)
        ->assertJson([
            'success' => false,
            'error' => ['code' => 'UNAUTHENTICATED'],
        ]);
});

test('revoca tokens al desactivar un usuario y rechaza con 403 USER_INACTIVE si el token sigue resuelto', function () {
    $viewer = User::where('email', 'viewer@football.local')->firstOrFail();

    $viewerLogin = $this->post('/auth/login', [
        'email' => 'viewer@football.local',
        'password' => 'Viewer123!',
    ]);
    $viewerToken = $viewerLogin->json('data.access_token');

    app('auth')->forgetGuards();

    $adminLogin = $this->post('/auth/login', [
        'email' => 'admin@football.local',
        'password' => 'Admin123!',
    ]);
    $adminToken = $adminLogin->json('data.access_token');

    app('auth')->forgetGuards();

    $this->withToken($adminToken)
        ->patch("/users/{$viewer->id}/status", ['is_active' => false])
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => ['is_active' => false],
        ]);

    app('auth')->forgetGuards();

    $this->withToken($viewerToken)
        ->get('/auth/me')
        ->assertStatus(401);

    Passport::actingAs($viewer->fresh());

    $this->get('/auth/me')
        ->assertStatus(403)
        ->assertJson([
            'success' => false,
            'error' => ['code' => 'USER_INACTIVE'],
        ]);
});
