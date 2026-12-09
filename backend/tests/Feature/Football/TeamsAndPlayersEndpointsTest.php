<?php

use App\Infrastructure\Persistence\Eloquent\Models\Competition;
use App\Infrastructure\Persistence\Eloquent\Models\Player;
use App\Infrastructure\Persistence\Eloquent\Models\Team;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Database\Seeders\DatabaseSeeder;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    $premier = Competition::create([
        'external_id' => 2021,
        'code' => 'PL',
        'name' => 'Premier League',
        'type' => 'LEAGUE',
        'area_name' => 'England',
    ]);

    $laLiga = Competition::create([
        'external_id' => 2014,
        'code' => 'PD',
        'name' => 'Primera Division',
        'type' => 'LEAGUE',
        'area_name' => 'Spain',
    ]);

    $arsenal = Team::create([
        'external_id' => 57,
        'name' => 'Arsenal FC',
        'short_name' => 'Arsenal',
        'tla' => 'ARS',
        'founded' => 1886,
        'venue' => 'Emirates Stadium',
    ]);

    $realMadrid = Team::create([
        'external_id' => 86,
        'name' => 'Real Madrid CF',
        'short_name' => 'Real Madrid',
        'tla' => 'RMA',
        'founded' => 1902,
        'venue' => 'Santiago Bernabéu',
    ]);

    $england = Team::create([
        'external_id' => 770,
        'name' => 'England',
        'short_name' => 'England',
        'tla' => 'ENG',
        'founded' => 1863,
        'venue' => 'Wembley Stadium',
    ]);

    $premier->teams()->attach($arsenal->id, ['season_year' => '2025']);
    $laLiga->teams()->attach($realMadrid->id, ['season_year' => '2025']);

    $saka = Player::create([
        'external_id' => 1001,
        'name' => 'Bukayo Saka',
        'position' => 'Right Winger',
        'shirt_number' => 7,
        'nationality' => 'England',
    ]);

    $bellingham = Player::create([
        'external_id' => 1002,
        'name' => 'Jude Bellingham',
        'position' => 'Attacking Midfield',
        'shirt_number' => 5,
        'nationality' => 'England',
    ]);

    $arsenal->players()->attach($saka->id, ['position' => 'Right Winger', 'shirt_number' => 7]);
    $england->players()->attach($saka->id, ['position' => 'Right Winger', 'shirt_number' => 7]);
    $realMadrid->players()->attach($bellingham->id, ['position' => 'Attacking Midfield', 'shirt_number' => 5]);
    $england->players()->attach($bellingham->id, ['position' => 'Attacking Midfield', 'shirt_number' => 10]);
});

test('lista equipos guardados con paginación, búsqueda y filtro por código de competición', function () {
    $admin = User::where('email', 'admin@football.local')->firstOrFail();
    Passport::actingAs($admin);

    $this->get('/team?per_page=2&page=1&sort_by=name&sort_dir=asc')
        ->assertStatus(200)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.pagination.total', 3)
        ->assertJsonPath('meta.pagination.last_page', 2);

    $this->get('/team?search=Arsenal&competition_code=PL')
        ->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.tla', 'ARS');
});

test('devuelve el detalle de un equipo con su plantilla (posición y dorsal) o 404 si no existe', function () {
    $admin = User::where('email', 'admin@football.local')->firstOrFail();
    Passport::actingAs($admin);

    $arsenal = Team::where('tla', 'ARS')->firstOrFail();

    $this->get("/team/{$arsenal->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Arsenal FC')
        ->assertJsonPath('data.players.0.name', 'Bukayo Saka')
        ->assertJsonPath('data.players.0.position', 'Right Winger')
        ->assertJsonPath('data.players.0.shirt_number', 7);

    $this->get('/team/999999')
        ->assertStatus(404)
        ->assertJsonPath('error.code', 'RESOURCE_NOT_FOUND');
});

test('lista jugadores guardados con paginación, búsqueda, filtros y relaciones N:M con equipos', function () {
    $admin = User::where('email', 'admin@football.local')->firstOrFail();
    Passport::actingAs($admin);

    $arsenal = Team::where('tla', 'ARS')->firstOrFail();

    $response = $this->get('/players?search=Bellingham&nationality=England&sort_by=name&sort_dir=asc');

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Jude Bellingham')
        ->assertJsonCount(2, 'data.0.teams');

    $this->get("/players?team_id={$arsenal->id}&position=Winger")
        ->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Bukayo Saka');

    $this->get('/players?competition_code=PD')
        ->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Jude Bellingham');
});

test('permite al viewer consultar /team, /team/{team_id} y /players y rechaza 401 sin sesión', function () {
    $arsenal = Team::where('tla', 'ARS')->firstOrFail();

    $this->get('/team')->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
    $this->get("/team/{$arsenal->id}")->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
    $this->get('/players')->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');

    $viewer = User::where('email', 'viewer@football.local')->firstOrFail();
    Passport::actingAs($viewer);

    $this->get('/team')->assertStatus(200);
    $this->get("/team/{$arsenal->id}")->assertStatus(200);
    $this->get('/players')->assertStatus(200);
});
