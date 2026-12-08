<?php

use App\Infrastructure\Persistence\Eloquent\Models\Competition;
use App\Infrastructure\Persistence\Eloquent\Models\ImportJob;
use App\Infrastructure\Persistence\Eloquent\Models\Permission;
use App\Infrastructure\Persistence\Eloquent\Models\Player;
use App\Infrastructure\Persistence\Eloquent\Models\Role;
use App\Infrastructure\Persistence\Eloquent\Models\Team;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('crea todas las tablas y columnas requeridas de ACL, dominio futbolístico, colas y Passport', function () {
    expect(Schema::hasColumns('roles', ['id', 'name', 'slug', 'description', 'is_system']))->toBeTrue()
        ->and(Schema::hasColumns('permissions', ['id', 'action', 'subject', 'description']))->toBeTrue()
        ->and(Schema::hasColumns('permission_role', ['role_id', 'permission_id']))->toBeTrue()
        ->and(Schema::hasColumns('users', ['id', 'name', 'email', 'password', 'role_id', 'is_active']))->toBeTrue()
        ->and(Schema::hasColumns('competitions', ['id', 'external_id', 'code', 'name', 'type', 'emblem_url', 'area_name', 'area_code', 'current_season_start', 'current_season_end', 'last_synced_at']))->toBeTrue()
        ->and(Schema::hasColumns('teams', ['id', 'external_id', 'name', 'short_name', 'tla', 'crest_url', 'address', 'website', 'founded', 'club_colors', 'venue']))->toBeTrue()
        ->and(Schema::hasColumns('competition_team', ['competition_id', 'team_id', 'season_year']))->toBeTrue()
        ->and(Schema::hasColumns('players', ['id', 'external_id', 'name', 'position', 'shirt_number', 'date_of_birth', 'nationality']))->toBeTrue()
        ->and(Schema::hasColumns('team_player', ['id', 'team_id', 'player_id', 'position', 'shirt_number', 'synced_at']))->toBeTrue()
        ->and(Schema::hasColumns('import_jobs', ['id', 'competition_code', 'requested_by_user_id', 'status', 'attempts', 'error_message', 'available_at', 'finished_at']))->toBeTrue()
        ->and(Schema::hasTable('oauth_clients'))->toBeTrue()
        ->and(Schema::hasTable('oauth_access_tokens'))->toBeTrue();
});

test('soporta las relaciones Eloquent de ACL y dominio futbolístico incluida la relación N:M equipo-jugador', function () {
    $role = Role::create([
        'name' => 'Administrador',
        'slug' => 'admin',
        'description' => 'Acceso completo',
        'is_system' => true,
    ]);

    $permission = Permission::create([
        'action' => 'read',
        'subject' => 'Competition',
        'description' => 'Ver competiciones',
    ]);

    $role->permissions()->attach($permission->id);

    $user = User::create([
        'name' => 'Admin Test',
        'email' => 'admin-rel@football.local',
        'password' => 'secret123',
        'role_id' => $role->id,
        'is_active' => true,
    ]);

    $competition = Competition::create([
        'external_id' => 2021,
        'code' => 'PL',
        'name' => 'Premier League',
        'type' => 'LEAGUE',
        'area_name' => 'England',
        'area_code' => 'ENG',
    ]);

    $club = Team::create([
        'external_id' => 57,
        'name' => 'Arsenal FC',
        'short_name' => 'Arsenal',
        'tla' => 'ARS',
    ]);

    $nationalTeam = Team::create([
        'external_id' => 770,
        'name' => 'England',
        'short_name' => 'England',
        'tla' => 'ENG',
    ]);

    $competition->teams()->attach($club->id, ['season_year' => '2025']);

    $player = Player::create([
        'external_id' => 1001,
        'name' => 'Bukayo Saka',
        'position' => 'Right Winger',
        'shirt_number' => 7,
        'nationality' => 'England',
    ]);

    $club->players()->attach($player->id, [
        'position' => 'Right Winger',
        'shirt_number' => 7,
        'synced_at' => now(),
    ]);

    $nationalTeam->players()->attach($player->id, [
        'position' => 'Right Winger',
        'shirt_number' => 7,
        'synced_at' => now(),
    ]);

    $importJob = ImportJob::create([
        'competition_code' => 'PL',
        'requested_by_user_id' => $user->id,
        'status' => 'queued',
        'attempts' => 0,
    ]);

    expect($user->role->is($role))->toBeTrue()
        ->and($role->users)->toHaveCount(1)
        ->and($role->permissions)->toHaveCount(1)
        ->and($permission->roles)->toHaveCount(1)
        ->and($competition->teams)->toHaveCount(1)
        ->and($competition->teams->first()->pivot->season_year)->toBe('2025')
        ->and($club->competitions)->toHaveCount(1)
        ->and($club->players)->toHaveCount(1)
        ->and($player->teams)->toHaveCount(2)
        ->and($player->teams->first()->pivot->shirt_number)->toBe(7)
        ->and($importJob->requestedBy->is($user))->toBeTrue();
});

test('exige restricciones únicas en tablas ACL y de fútbol para evitar duplicados', function () {
    $role = Role::create(['name' => 'Viewer', 'slug' => 'viewer', 'is_system' => true]);
    Permission::create(['action' => 'read', 'subject' => 'Team']);
    User::create([
        'name' => 'User One',
        'email' => 'unique@football.local',
        'password' => 'password123',
        'role_id' => $role->id,
        'is_active' => true,
    ]);

    $competition = Competition::create(['external_id' => 2014, 'code' => 'PD', 'name' => 'Primera Division']);
    $team = Team::create(['external_id' => 86, 'name' => 'Real Madrid CF']);
    $player = Player::create(['external_id' => 2001, 'name' => 'Vinicius Junior', 'position' => 'Left Winger', 'shirt_number' => 7]);

    DB::table('competition_team')->insert(['competition_id' => $competition->id, 'team_id' => $team->id]);
    DB::table('team_player')->insert(['team_id' => $team->id, 'player_id' => $player->id]);

    expect(fn () => Role::create(['name' => 'Viewer Dup', 'slug' => 'viewer']))->toThrow(QueryException::class)
        ->and(fn () => Permission::create(['action' => 'read', 'subject' => 'Team']))->toThrow(QueryException::class)
        ->and(fn () => User::create([
            'name' => 'User Two',
            'email' => 'unique@football.local',
            'password' => 'password123',
            'role_id' => $role->id,
        ]))->toThrow(QueryException::class)
        ->and(fn () => Competition::create(['external_id' => 9999, 'code' => 'PD', 'name' => 'Dup Code']))->toThrow(QueryException::class)
        ->and(fn () => Competition::create(['external_id' => 2014, 'code' => 'PD2', 'name' => 'Dup Ext']))->toThrow(QueryException::class)
        ->and(fn () => Team::create(['external_id' => 86, 'name' => 'Dup Team']))->toThrow(QueryException::class)
        ->and(fn () => Player::create(['external_id' => 2001, 'name' => 'Dup Player']))->toThrow(QueryException::class)
        ->and(fn () => DB::table('competition_team')->insert(['competition_id' => $competition->id, 'team_id' => $team->id]))->toThrow(QueryException::class)
        ->and(fn () => DB::table('team_player')->insert(['team_id' => $team->id, 'player_id' => $player->id]))->toThrow(QueryException::class);
});
