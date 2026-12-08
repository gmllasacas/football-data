<?php

use App\Domain\Exceptions\ExternalServiceErrorException;
use App\Domain\Exceptions\ExternalServiceUnavailableException;
use App\Domain\Exceptions\InactiveUserException;
use App\Domain\Exceptions\RateLimitExceededException;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Exceptions\UnauthorizedDomainActionException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware('api')->group(function () {
        Route::get('/_test/errors/401', function () {
            throw new AuthenticationException('No autenticado.');
        });
        Route::get('/_test/errors/403-forbidden', function () {
            throw new UnauthorizedDomainActionException('No tienes permiso para esta acción.');
        });
        Route::get('/_test/errors/403-inactive', function () {
            throw new InactiveUserException('Tu usuario se encuentra desactivado.');
        });
        Route::get('/_test/errors/404', function () {
            throw new ResourceNotFoundException('El recurso solicitado no existe.');
        });
        Route::post('/_test/errors/422', function (Request $request) {
            $request->validate([
                'email' => ['required', 'email'],
            ]);
        });
        Route::get('/_test/errors/429', function () {
            throw new RateLimitExceededException(
                message: 'Se alcanzó el límite de 10 peticiones por minuto.',
                retryAfter: 42,
                queued: true,
                competitionCode: 'PL'
            );
        });
        Route::get('/_test/errors/502', function () {
            throw new ExternalServiceErrorException('Respuesta inválida desde football-data.org.');
        });
        Route::get('/_test/errors/503', function () {
            throw new ExternalServiceUnavailableException('No se pudo conectar con football-data.org.');
        });
    });
});

test('expone rutas API sin prefijo /api y fuerza JSON uniforme en 404 incluso sin header Accept', function () {
    $response = $this->get('/ruta-inexistente-sin-api');

    $response->assertStatus(404)
        ->assertHeader('content-type', 'application/json')
        ->assertJsonStructure([
            'success',
            'error' => ['code', 'message', 'details', 'meta'],
        ])
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'RESOURCE_NOT_FOUND',
            ],
        ]);
});

test('formatea correctamente errores 401 y 403 incluyendo usuario inactivo', function () {
    $this->get('/_test/errors/401')
        ->assertStatus(401)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'UNAUTHENTICATED',
            ],
        ]);

    $this->get('/_test/errors/403-forbidden')
        ->assertStatus(403)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'FORBIDDEN',
                'message' => 'No tienes permiso para esta acción.',
            ],
        ]);

    $this->get('/_test/errors/403-inactive')
        ->assertStatus(403)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'USER_INACTIVE',
                'message' => 'Tu usuario se encuentra desactivado.',
            ],
        ]);
});

test('formatea correctamente errores 404 y 422 de validación', function () {
    $this->get('/_test/errors/404')
        ->assertStatus(404)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'RESOURCE_NOT_FOUND',
                'message' => 'El recurso solicitado no existe.',
            ],
        ]);

    $response422 = $this->post('/_test/errors/422', ['email' => 'no-es-correo']);

    $response422->assertStatus(422)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'VALIDATION_ERROR',
            ],
        ])
        ->assertJsonStructure([
            'success',
            'error' => [
                'code',
                'message',
                'details' => ['email'],
                'meta',
            ],
        ]);
});

test('formatea correctamente errores 429 con Retry-After y errores externos 502 y 503', function () {
    $this->get('/_test/errors/429')
        ->assertStatus(429)
        ->assertHeader('Retry-After', '42')
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'RATE_LIMIT_EXCEEDED',
                'meta' => [
                    'retry_after' => 42,
                    'queued' => true,
                    'competition_code' => 'PL',
                ],
            ],
        ]);

    $this->get('/_test/errors/502')
        ->assertStatus(502)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'UPSTREAM_ERROR',
            ],
        ]);

    $this->get('/_test/errors/503')
        ->assertStatus(503)
        ->assertJson([
            'success' => false,
            'error' => [
                'code' => 'UPSTREAM_UNAVAILABLE',
            ],
        ]);
});
