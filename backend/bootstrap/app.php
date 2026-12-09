<?php

use App\Domain\Exceptions\DomainException;
use App\Http\Middleware\CheckAbility;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(ForceJsonResponse::class);
        $middleware->alias([
            'active.user' => EnsureUserIsActive::class,
            'ability' => CheckAbility::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(static fn (Request $request, Throwable $e): bool => true);

        $exceptions->render(static function (DomainException $e) {
            return ApiResponse::error(
                code: $e->errorCode(),
                message: $e->getMessage(),
                status: $e->statusCode(),
                details: $e->details(),
                meta: $e->meta(),
                headers: $e->headers(),
            );
        });

        $exceptions->render(static function (AuthenticationException $e) {
            return ApiResponse::error(
                code: 'UNAUTHENTICATED',
                message: 'Sesión no autenticada o token inválido.',
                status: 401,
            );
        });

        $exceptions->render(static function (AuthorizationException|AccessDeniedHttpException $e) {
            return ApiResponse::error(
                code: 'FORBIDDEN',
                message: 'No tienes permiso para realizar esta acción.',
                status: 403,
            );
        });

        $exceptions->render(static function (ValidationException $e) {
            return ApiResponse::error(
                code: 'VALIDATION_ERROR',
                message: 'Los datos proporcionados no son válidos.',
                status: 422,
                details: $e->errors(),
            );
        });

        $exceptions->render(static function (ModelNotFoundException|NotFoundHttpException $e) {
            return ApiResponse::error(
                code: 'RESOURCE_NOT_FOUND',
                message: 'El recurso solicitado no existe.',
                status: 404,
            );
        });

        $exceptions->render(static function (ThrottleRequestsException $e) {
            $headers = $e->getHeaders();
            $retryAfter = isset($headers['Retry-After']) ? (int) $headers['Retry-After'] : 60;

            return ApiResponse::error(
                code: 'RATE_LIMIT_EXCEEDED',
                message: 'Se alcanzó el límite de peticiones permitido.',
                status: 429,
                meta: ['retry_after' => $retryAfter],
                headers: ['Retry-After' => (string) $retryAfter],
            );
        });

        $exceptions->render(static function (MethodNotAllowedHttpException $e) {
            return ApiResponse::error(
                code: 'METHOD_NOT_ALLOWED',
                message: 'El método HTTP no está permitido para esta ruta.',
                status: 405,
            );
        });
    })->create();
