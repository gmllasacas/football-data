<?php

namespace App\Http\Controllers;

use App\Application\Commands\Users\AssignUserRoleHandler;
use App\Application\Commands\Users\CreateUserHandler;
use App\Application\Commands\Users\ToggleUserStatusHandler;
use App\Application\Commands\Users\UpdateUserHandler;
use App\Application\Queries\Users\GetUserHandler;
use App\Application\Queries\Users\ListUsersHandler;
use App\Http\Requests\Users\AssignUserRoleRequest;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Requests\Users\UpdateUserStatusRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request, ListUsersHandler $handler): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $page = max(1, (int) $request->query('page', 1));

        $filters = [
            'search' => $request->query('search'),
            'role_id' => $request->query('role_id'),
            'is_active' => $request->query('is_active'),
            'sort_by' => $request->query('sort_by', 'id'),
            'sort_dir' => $request->query('sort_dir', 'asc'),
        ];

        $paginator = $handler->handle($filters, $perPage, $page);

        return ApiResponse::paginated(
            paginator: $paginator,
            items: UserResource::collection($paginator->getCollection())->resolve($request),
            message: 'Listado de usuarios obtenido correctamente.',
            meta: ['filters' => $filters],
        );
    }

    public function store(StoreUserRequest $request, CreateUserHandler $handler): JsonResponse
    {
        $user = $handler->handle($request->validated());

        return ApiResponse::success(
            data: (new UserResource($user))->resolve($request),
            message: 'Usuario creado correctamente.',
            status: 201,
        );
    }

    public function show(Request $request, int $id, GetUserHandler $handler): JsonResponse
    {
        $user = $handler->handle($id);

        return ApiResponse::success(
            data: (new UserResource($user))->resolve($request),
            message: 'Usuario obtenido correctamente.',
        );
    }

    public function update(UpdateUserRequest $request, int $id, UpdateUserHandler $handler): JsonResponse
    {
        $user = $handler->handle($id, $request->validated());

        return ApiResponse::success(
            data: (new UserResource($user))->resolve($request),
            message: 'Usuario actualizado correctamente.',
        );
    }

    public function updateStatus(UpdateUserStatusRequest $request, int $id, ToggleUserStatusHandler $handler): JsonResponse
    {
        $user = $handler->handle($id, (bool) $request->validated('is_active'));

        return ApiResponse::success(
            data: (new UserResource($user))->resolve($request),
            message: 'Estado del usuario actualizado correctamente.',
        );
    }

    public function assignRole(AssignUserRoleRequest $request, int $id, AssignUserRoleHandler $handler): JsonResponse
    {
        $user = $handler->handle($id, (int) $request->validated('role_id'));

        return ApiResponse::success(
            data: (new UserResource($user))->resolve($request),
            message: 'Rol asignado correctamente.',
        );
    }
}
