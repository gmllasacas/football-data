<?php

use App\Application\Jobs\ImportCompetitionJob;
use App\Domain\Ports\RateLimiterInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Competition;
use App\Infrastructure\Persistence\Eloquent\Models\Player;
use App\Infrastructure\Persistence\Eloquent\Models\Role;
use App\Infrastructure\Persistence\Eloquent\Models\Team;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\ClientRepository;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    app(ClientRepository::class)->createPersonalAccessGrantClient('Football Data SPA', 'users');
    Cache::flush();
});

test('flujo completo de aceptación: admin importa ligas, crea usuario viewer, valida permisos y desactiva acceso', function () {
    $adminLogin = $this->post('/auth/login', [
        'email' => 'admin@football.local',
        'password' => 'Admin123!',
    ])->assertStatus(200);

    $adminToken = (string) $adminLogin->json('data.access_token');
    app('auth')->forgetGuards();

    $this->withToken($adminToken)
        ->get('/competitions')
        ->assertStatus(200)
        ->assertJsonPath('meta.source', 'upstream');

    $this->withToken($adminToken)
        ->get('/competitions/PL')
        ->assertStatus(200)
        ->assertJsonPath('data.code', 'PL');

    $this->withToken($adminToken)
        ->get('/competitions/CL')
        ->assertStatus(200)
        ->assertJsonPath('data.code', 'CL');

    expect(Team::where('external_id', 57)->count())->toBe(1)
        ->and(Player::where('external_id', 1001)->count())->toBe(1);

    $arsenal = Team::where('external_id', 57)->firstOrFail();

    $this->withToken($adminToken)
        ->get('/team?competition_code=PL')
        ->assertStatus(200)
        ->assertJsonCount(2, 'data');

    $this->withToken($adminToken)
        ->get("/team/{$arsenal->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Arsenal FC');

    $this->withToken($adminToken)
        ->get('/players?search=Saka')
        ->assertStatus(200)
        ->assertJsonPath('data.0.name', 'Bukayo Saka');

    $viewerRole = Role::where('slug', 'viewer')->firstOrFail();

    $createdUser = $this->withToken($adminToken)
        ->post('/users', [
            'name' => 'Analista Interno',
            'email' => 'analista@football.local',
            'password' => 'Analista123!',
            'role_id' => $viewerRole->id,
            'is_active' => true,
        ])
        ->assertStatus(201);

    $viewerId = (int) $createdUser->json('data.id');
    app('auth')->forgetGuards();

    $viewerLogin = $this->post('/auth/login', [
        'email' => 'analista@football.local',
        'password' => 'Analista123!',
    ])->assertStatus(200);

    $viewerToken = (string) $viewerLogin->json('data.access_token');
    app('auth')->forgetGuards();

    $this->withToken($viewerToken)->get('/competitions')->assertStatus(200);
    $this->withToken($viewerToken)->get('/competitions/PL')->assertStatus(200)->assertJsonPath('meta.source', 'database');
    $this->withToken($viewerToken)->get('/team')->assertStatus(200);
    $this->withToken($viewerToken)->get("/team/{$arsenal->id}")->assertStatus(200);
    $this->withToken($viewerToken)->get('/players')->assertStatus(200);

    $this->withToken($viewerToken)->get('/competitions/PD')->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->withToken($viewerToken)->get('/competitions/PL?refresh=true')->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->withToken($viewerToken)->get('/users')->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    $this->withToken($viewerToken)->get('/roles')->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');

    app('auth')->forgetGuards();

    $this->withToken($adminToken)
        ->patch("/users/{$viewerId}/status", ['is_active' => false])
        ->assertStatus(200)
        ->assertJsonPath('data.is_active', false);

    app('auth')->forgetGuards();

    $this->withToken($viewerToken)
        ->get('/auth/me')
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'UNAUTHENTICATED');

    $this->post('/auth/login', [
        'email' => 'analista@football.local',
        'password' => 'Analista123!',
    ])
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'USER_INACTIVE');
});

test('flujo de aceptación: al superar 10 req/min encola la importación y al liberarse el cupo el worker la completa', function () {
    $adminLogin = $this->post('/auth/login', [
        'email' => 'admin@football.local',
        'password' => 'Admin123!',
    ])->assertStatus(200);

    $adminToken = (string) $adminLogin->json('data.access_token');
    app('auth')->forgetGuards();

    Queue::fake();
    $rateLimiter = app(RateLimiterInterface::class);
    for ($i = 0; $i < 10; $i++) {
        $rateLimiter->attempt('football-data:outbound', 10, 60);
    }

    $this->withToken($adminToken)
        ->get('/competitions/BL1')
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJsonPath('error.code', 'RATE_LIMIT_EXCEEDED')
        ->assertJsonPath('error.meta.queued', true);

    $importStatus = $this->withToken($adminToken)
        ->get('/competitions/BL1/import-status')
        ->assertStatus(200)
        ->assertJsonPath('data.status', 'queued');

    $jobId = (int) $importStatus->json('data.id');
    $adminId = (int) $adminLogin->json('data.user.id');

    $this->travel(61)->seconds();

    app()->call([new ImportCompetitionJob('BL1', $adminId, $jobId), 'handle']);

    $this->withToken($adminToken)
        ->get('/competitions/BL1/import-status')
        ->assertStatus(200)
        ->assertJsonPath('data.status', 'completed');

    expect(Competition::where('code', 'BL1')->first()?->last_synced_at)->not->toBeNull();
});
