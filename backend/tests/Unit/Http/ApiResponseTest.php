<?php

use App\Http\Responses\ApiResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

uses(TestCase::class);

test('construye una respuesta de éxito con el envelope estándar', function () {
    $response = ApiResponse::success(
        data: ['code' => 'PL', 'name' => 'Premier League'],
        message: 'Competición obtenida',
        meta: ['source' => 'database']
    );

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getData(true))->toBe([
            'success' => true,
            'message' => 'Competición obtenida',
            'data' => ['code' => 'PL', 'name' => 'Premier League'],
            'meta' => ['source' => 'database'],
        ]);
});

test('construye una respuesta paginada con metadatos de paginación y filtros', function () {
    $paginator = new LengthAwarePaginator(
        items: [['id' => 1, 'name' => 'Arsenal FC']],
        total: 20,
        perPage: 10,
        currentPage: 1
    );

    $response = ApiResponse::paginated(
        paginator: $paginator,
        items: [['id' => 1, 'name' => 'Arsenal FC']],
        message: 'Listado de equipos',
        meta: ['source' => 'database', 'filters' => ['search' => 'Arsenal']]
    );

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getData(true))->toBe([
            'success' => true,
            'message' => 'Listado de equipos',
            'data' => [['id' => 1, 'name' => 'Arsenal FC']],
            'meta' => [
                'source' => 'database',
                'filters' => ['search' => 'Arsenal'],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => 10,
                    'total' => 20,
                    'last_page' => 2,
                    'from' => 1,
                    'to' => 1,
                ],
            ],
        ]);
});

test('construye una respuesta de error con código, mensaje, detalles, meta y headers', function () {
    $response = ApiResponse::error(
        code: 'RATE_LIMIT_EXCEEDED',
        message: 'Límite de peticiones excedido',
        status: 429,
        details: null,
        meta: ['retry_after' => 30, 'queued' => true],
        headers: ['Retry-After' => '30']
    );

    expect($response->getStatusCode())->toBe(429)
        ->and($response->headers->get('Retry-After'))->toBe('30')
        ->and($response->getData(true))->toBe([
            'success' => false,
            'error' => [
                'code' => 'RATE_LIMIT_EXCEEDED',
                'message' => 'Límite de peticiones excedido',
                'details' => null,
                'meta' => ['retry_after' => 30, 'queued' => true],
            ],
        ]);
});
