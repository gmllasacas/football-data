<?php

use App\Infrastructure\External\FootballData\RedisFootballDataRateLimiter;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Tests\TestCase;

uses(TestCase::class);

test('permite hasta 10 consumos dentro de la ventana de 60 segundos y bloquea el intento 11 devolviendo retryAfter positivo', function () {
    $cache = new Repository(new ArrayStore);
    $limiter = new RedisFootballDataRateLimiter($cache);
    $key = 'football-data:test';

    for ($i = 1; $i <= 10; $i++) {
        $result = $limiter->attempt($key, 10, 60);

        expect($result['allowed'])->toBeTrue()
            ->and($result['remaining'])->toBe(10 - $i)
            ->and($result['retry_after'])->toBe(0);
    }

    $blocked = $limiter->attempt($key, 10, 60);

    expect($blocked['allowed'])->toBeFalse()
        ->and($blocked['remaining'])->toBe(0)
        ->and($blocked['retry_after'])->toBeGreaterThan(0)
        ->and($blocked['retry_after'])->toBeLessThanOrEqual(60)
        ->and($limiter->remaining($key, 10))->toBe(0)
        ->and($limiter->retryAfter($key))->toBeGreaterThan(0);
});

test('restablece el cupo automáticamente cuando expira la ventana de 60 segundos', function () {
    $cache = new Repository(new ArrayStore);
    $limiter = new RedisFootballDataRateLimiter($cache);
    $key = 'football-data:window';

    for ($i = 0; $i < 10; $i++) {
        $limiter->attempt($key, 10, 60);
    }

    expect($limiter->attempt($key, 10, 60)['allowed'])->toBeFalse();

    $this->travel(61)->seconds();

    $afterWindow = $limiter->attempt($key, 10, 60);

    expect($afterWindow['allowed'])->toBeTrue()
        ->and($afterWindow['remaining'])->toBe(9);
});

test('permite reiniciar manualmente el contador de límite para una clave', function () {
    $cache = new Repository(new ArrayStore);
    $limiter = new RedisFootballDataRateLimiter($cache);
    $key = 'football-data:reset';

    for ($i = 0; $i < 10; $i++) {
        $limiter->attempt($key, 10, 60);
    }

    expect($limiter->attempt($key, 10, 60)['allowed'])->toBeFalse();

    $limiter->reset($key);

    $afterReset = $limiter->attempt($key, 10, 60);

    expect($afterReset['allowed'])->toBeTrue()
        ->and($afterReset['remaining'])->toBe(9);
});
