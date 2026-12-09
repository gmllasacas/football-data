<?php

use App\Application\Jobs\ImportCompetitionJob;
use App\Domain\Events\CompetitionImported;
use App\Domain\Events\CompetitionImportQueued;
use App\Domain\Exceptions\ExternalServiceUnavailableException;
use App\Domain\Ports\FootballDataGatewayInterface;
use App\Domain\Ports\RateLimiterInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Competition;
use App\Infrastructure\Persistence\Eloquent\Models\ImportJob;
use App\Infrastructure\Persistence\Eloquent\Models\Player;
use App\Infrastructure\Persistence\Eloquent\Models\Team;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Cache::flush();
});

test('lista competiciones desde el gateway y las cachea con TTL evitando llamadas repetidas', function () {
    $admin = User::where('email', 'admin@football.local')->firstOrFail();
    Passport::actingAs($admin);

    $first = $this->get('/competitions');

    $first->assertStatus(200)
        ->assertJson([
            'success' => true,
            'meta' => [
                'source' => 'upstream',
            ],
        ])
        ->assertJsonStructure([
            'data' => [
                ['id', 'code', 'name', 'type', 'area_name', 'is_imported'],
            ],
            'meta' => ['source', 'pagination'],
        ]);

    expect(Competition::count())->toBeGreaterThan(0);

    $second = $this->get('/competitions?search=Premier&type=LEAGUE');

    $second->assertStatus(200)
        ->assertJson([
            'success' => true,
            'meta' => [
                'source' => 'cache',
            ],
        ]);

    expect($second->json('data.0.code'))->toBe('PL');
});

test('permite al viewer consultar competiciones locales o cacheadas y rechaza 403 si solicita refresh', function () {
    $viewer = User::where('email', 'viewer@football.local')->firstOrFail();
    Passport::actingAs($viewer);

    $this->get('/competitions')
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [],
            'meta' => ['source' => 'database'],
        ]);

    $this->get('/competitions?refresh=true')
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'FORBIDDEN');
});

test('valida el formato del código de competición en GET /competitions/{competition_id} devolviendo 422', function () {
    $admin = User::where('email', 'admin@football.local')->firstOrFail();
    Passport::actingAs($admin);

    $this->get('/competitions/invalid-code!')
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'VALIDATION_ERROR');

    $this->get('/competitions/A')
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'VALIDATION_ERROR');
});

test('importa una liga por código normalizado y persiste equipos y jugadores N:M sin duplicados al consultar dos veces', function () {
    Event::fake([CompetitionImported::class]);

    $admin = User::where('email', 'admin@football.local')->firstOrFail();
    Passport::actingAs($admin);

    $first = $this->get('/competitions/pl');

    $first->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'code' => 'PL',
            ],
            'meta' => [
                'source' => 'upstream',
            ],
        ])
        ->assertJsonStructure([
            'data' => [
                'id',
                'code',
                'name',
                'teams' => [
                    ['id', 'name', 'tla'],
                ],
            ],
        ]);

    $competitionsCount = Competition::count();
    $teamsCount = Team::count();
    $playersCount = Player::count();
    $pivotCompTeamCount = DB::table('competition_team')->count();
    $pivotTeamPlayerCount = DB::table('team_player')->count();

    expect($teamsCount)->toBeGreaterThan(0)
        ->and($playersCount)->toBeGreaterThan(0)
        ->and($pivotCompTeamCount)->toBe($teamsCount)
        ->and($pivotTeamPlayerCount)->toBeGreaterThan(0);

    Event::assertDispatched(CompetitionImported::class, fn (CompetitionImported $event) => $event->competitionCode === 'PL');

    $second = $this->get('/competitions/PL');

    $second->assertStatus(200)
        ->assertJsonPath('meta.source', 'database');

    $third = $this->get('/competitions/PL?refresh=true');

    $third->assertStatus(200)
        ->assertJsonPath('meta.source', 'upstream');

    expect(Competition::count())->toBe($competitionsCount)
        ->and(Team::count())->toBe($teamsCount)
        ->and(Player::count())->toBe($playersCount)
        ->and(DB::table('competition_team')->count())->toBe($pivotCompTeamCount)
        ->and(DB::table('team_player')->count())->toBe($pivotTeamPlayerCount);
});

test('rechaza con 403 FORBIDDEN cuando el viewer consulta una liga no importada o pide refresh', function () {
    $viewer = User::where('email', 'viewer@football.local')->firstOrFail();
    $admin = User::where('email', 'admin@football.local')->firstOrFail();

    Passport::actingAs($viewer);

    $this->get('/competitions/PL')
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'FORBIDDEN');

    Passport::actingAs($admin);
    $this->get('/competitions/PL')->assertStatus(200);

    Passport::actingAs($viewer);
    $this->get('/competitions/PL')
        ->assertStatus(200)
        ->assertJsonPath('data.code', 'PL')
        ->assertJsonPath('meta.source', 'database');

    $this->get('/competitions/PL?refresh=true')
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'FORBIDDEN');
});

test('encola ImportCompetitionJob y devuelve 429 con Retry-After al agotar 10 req/min sin copia local', function () {
    Queue::fake();
    Event::fake([CompetitionImportQueued::class]);

    $admin = User::where('email', 'admin@football.local')->firstOrFail();
    Passport::actingAs($admin);

    $rateLimiter = app(RateLimiterInterface::class);
    for ($i = 0; $i < 10; $i++) {
        $rateLimiter->attempt('football-data:outbound', 10, 60);
    }

    $response = $this->get('/competitions/PD');

    $response->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'RATE_LIMIT_EXCEEDED',
                'meta' => [
                    'queued' => true,
                    'competition_code' => 'PD',
                ],
            ],
        ]);

    Queue::assertPushed(ImportCompetitionJob::class, fn (ImportCompetitionJob $job) => $job->competitionCode === 'PD');
    Event::assertDispatched(CompetitionImportQueued::class, fn (CompetitionImportQueued $event) => $event->competitionCode === 'PD');

    $this->assertDatabaseHas('import_jobs', [
        'competition_code' => 'PD',
        'status' => 'queued',
        'requested_by_user_id' => $admin->id,
    ]);

    $this->get('/competitions/PD/import-status')
        ->assertStatus(200)
        ->assertJsonPath('data.competition_code', 'PD')
        ->assertJsonPath('data.status', 'queued');
});

test('responde 200 con fallback local y encola refresco cuando se agota el cupo en refresh sobre liga existente', function () {
    $admin = User::where('email', 'admin@football.local')->firstOrFail();
    Passport::actingAs($admin);

    $this->get('/competitions/PL')->assertStatus(200);

    Queue::fake();
    $rateLimiter = app(RateLimiterInterface::class);
    for ($i = 0; $i < 10; $i++) {
        $rateLimiter->attempt('football-data:outbound', 10, 60);
    }

    $this->get('/competitions/PL?refresh=true')
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => ['code' => 'PL'],
            'meta' => [
                'source' => 'database_fallback',
                'refresh_queued' => true,
            ],
        ]);

    Queue::assertPushed(ImportCompetitionJob::class, fn (ImportCompetitionJob $job) => $job->competitionCode === 'PL');
});

test('maneja fallos de football-data.org con fallback 200 si existe copia local o 503 si no existe', function () {
    $admin = User::where('email', 'admin@football.local')->firstOrFail();
    Passport::actingAs($admin);

    $this->get('/competitions/PL')->assertStatus(200);

    $failingGateway = new class implements FootballDataGatewayInterface
    {
        public function listCompetitions(): array
        {
            throw new ExternalServiceUnavailableException('Servicio no disponible.');
        }

        public function getCompetition(string $code): array
        {
            throw new ExternalServiceUnavailableException('Servicio no disponible.');
        }

        public function getCompetitionTeams(string $code): array
        {
            throw new ExternalServiceUnavailableException('Servicio no disponible.');
        }
    };

    $this->app->instance(FootballDataGatewayInterface::class, $failingGateway);

    $this->get('/competitions/BL1')
        ->assertStatus(503)
        ->assertJsonPath('error.code', 'UPSTREAM_UNAVAILABLE');

    $this->get('/competitions/PL?refresh=true')
        ->assertStatus(200)
        ->assertJsonPath('data.code', 'PL')
        ->assertJsonPath('meta.source', 'database_fallback')
        ->assertJsonStructure(['meta' => ['upstream_warning']]);
});

test('ImportCompetitionJob ejecuta la importación en segundo plano y marca el estado como completed', function () {
    Event::fake([CompetitionImported::class]);

    $admin = User::where('email', 'admin@football.local')->firstOrFail();

    $importJob = ImportJob::create([
        'competition_code' => 'PD',
        'requested_by_user_id' => $admin->id,
        'status' => 'queued',
        'attempts' => 0,
    ]);

    app()->call([new ImportCompetitionJob('PD', $admin->id, $importJob->id), 'handle']);

    $importJob->refresh();

    expect($importJob->status)->toBe('completed')
        ->and($importJob->finished_at)->not->toBeNull()
        ->and(Competition::where('code', 'PD')->exists())->toBeTrue();

    Event::assertDispatched(CompetitionImported::class, fn (CompetitionImported $event) => $event->competitionCode === 'PD');
});
