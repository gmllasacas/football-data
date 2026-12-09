<?php

namespace App\Http\Controllers;

use App\Application\Queries\Roles\ListPermissionsHandler;
use App\Http\Resources\PermissionResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    public function index(Request $request, ListPermissionsHandler $handler): JsonResponse
    {
        $permissions = $handler->handle();

        return ApiResponse::success(
            data: PermissionResource::collection($permissions)->resolve($request),
            message: 'Catálogo de permisos obtenido correctamente.',
        );
    }
}
