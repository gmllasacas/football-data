<?php

use App\Infrastructure\Persistence\Eloquent\Models\Competition;
use App\Infrastructure\Persistence\Eloquent\Models\ImportJob;
use App\Infrastructure\Persistence\Eloquent\Models\Player;
use App\Infrastructure\Persistence\Eloquent\Models\Role;
use App\Infrastructure\Persistence\Eloquent\Models\User;

test('configura los casts y atributos ocultos esperados en el modelo User', function () {
    $user = new User;

    expect($user->getHidden())->toContain('password', 'remember_token')
        ->and($user->getCasts())->toMatchArray([
            'password' => 'hashed',
            'is_active' => 'boolean',
        ]);
});

test('configura los casts esperados en los modelos Role, Competition, Player e ImportJob', function () {
    $role = new Role;
    $competition = new Competition;
    $player = new Player;
    $importJob = new ImportJob;

    expect($role->getCasts())->toMatchArray([
        'is_system' => 'boolean',
    ])
        ->and($competition->getCasts())->toMatchArray([
            'current_season_start' => 'date',
            'current_season_end' => 'date',
            'last_synced_at' => 'datetime',
        ])
        ->and($player->getCasts())->toMatchArray([
            'date_of_birth' => 'date',
            'shirt_number' => 'integer',
        ])
        ->and($importJob->getCasts())->toMatchArray([
            'attempts' => 'integer',
            'available_at' => 'datetime',
            'finished_at' => 'datetime',
        ]);
});
