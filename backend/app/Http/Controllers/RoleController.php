<?php

namespace App\Http\Controllers;

use App\Application\Commands\Roles\CreateRoleHandler;
use App\Application\Commands\Roles\DeleteRoleHandler;
use App\Application\Commands\Roles\SyncRolePermissionsHandler;
use App\Application\Commands\Roles\UpdateRoleHandler;
use App\Application\Queries\Roles\GetRoleHandler;
use App\Application\Queries\Roles\ListRolesHandler;
use App\Http\Requests\Roles\StoreRoleRequest;
use App\Http\Requests\Roles\SyncRolePermissionsRequest;
use App\Http\Requests\Roles\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index(Request $request, ListRolesHandler $handler): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $page = max(1, (int) $request->query('page', 1));

        $filters = [
            'search' => $request->query('search'),
            'sort_dir' => $request->query('sort_dir', 'asc'),
        ];

        $paginator = $handler->handle($filters, $perPage, $page);

        return ApiResponse::paginated(
            paginator: $paginator,
            items: RoleResource::collection($paginator->getCollection())->resolve($request),
            message: 'Listado de roles obtenido correctamente.',
            meta: ['filters' => $filters],
        );
    }

    public function store(StoreRoleRequest $request, CreateRoleHandler $handler): JsonResponse
    {
        $role = $handler->handle($request->validated());

        return ApiResponse::success(
            data: (new RoleResource($role))->resolve($request),
            message: 'Rol creado correctamente.',
            status: 201,
        );
    }

    public function show(Request $request, int $id, GetRoleHandler $handler): JsonResponse
    {
        $role = $handler->handle($id);

        return ApiResponse::success(
            data: (new RoleResource($role))->resolve($request),
            message: 'Rol obtenido correctamente.',
        );
    }

    public function update(UpdateRoleRequest $request, int $id, UpdateRoleHandler $handler): JsonResponse
    {
        $role = $handler->handle($id, $request->validated());

        return ApiResponse::success(
            data: (new RoleResource($role))->resolve($request),
            message: 'Rol actualizado correctamente.',
        );
    }

    public function destroy(int $id, DeleteRoleHandler $handler): JsonResponse
    {
        $handler->handle($id);

        return ApiResponse::success(null, 'Rol eliminado correctamente.');
    }

    public function syncPermissions(SyncRolePermissionsRequest $request, int $id, SyncRolePermissionsHandler $handler): JsonResponse
    {
        $role = $handler->handle($id, $request->validated('permission_ids'));

        return ApiResponse::success(
            data: (new RoleResource($role))->resolve($request),
            message: 'Permisos del rol actualizados correctamente.',
        );
    }
}
