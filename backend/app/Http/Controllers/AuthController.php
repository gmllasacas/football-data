<?php

namespace App\Http\Controllers;

use App\Application\Commands\Auth\LoginUserHandler;
use App\Application\Commands\Auth\LogoutUserHandler;
use App\Application\Queries\Auth\GetCurrentUserHandler;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login(LoginRequest $request, LoginUserHandler $handler): JsonResponse
    {
        $result = $handler->handle(
            email: (string) $request->validated('email'),
            password: (string) $request->validated('password'),
        );

        return ApiResponse::success([
            'access_token' => $result['access_token'],
            'token_type' => $result['token_type'],
            'expires_at' => $result['expires_at'],
            'user' => (new UserResource($result['user']))->resolve($request),
            'abilities' => $result['abilities'],
        ], 'Sesión iniciada correctamente.');
    }

    public function logout(Request $request, LogoutUserHandler $handler): JsonResponse
    {
        $handler->handle($request->user());

        return ApiResponse::success(null, 'Sesión cerrada correctamente.');
    }

    public function me(Request $request, GetCurrentUserHandler $handler): JsonResponse
    {
        $result = $handler->handle($request->user());

        return ApiResponse::success([
            'user' => (new UserResource($result['user']))->resolve($request),
            'abilities' => $result['abilities'],
        ], 'Perfil obtenido correctamente.');
    }
}
