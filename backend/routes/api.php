<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UserController;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => ApiResponse::success([
    'service' => config('app.name'),
    'status' => 'ok',
], 'API operativa'));

Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware(['auth:api', 'active.user'])->group(function (): void {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::get('/competitions', [CompetitionController::class, 'index'])->middleware('ability:read,Competition');
    Route::get('/competitions/{competition_id}/import-status', [CompetitionController::class, 'importStatus'])->middleware('ability:read,Competition');
    Route::get('/competitions/{competition_id}', [CompetitionController::class, 'show'])->middleware('ability:read,Competition');
    Route::get('/team', [TeamController::class, 'index'])->middleware('ability:read,Team');
    Route::get('/team/{team_id}', [TeamController::class, 'show'])->middleware('ability:read,Team');
    Route::get('/players', [PlayerController::class, 'index'])->middleware('ability:read,Player');

    Route::get('/users', [UserController::class, 'index'])->middleware('ability:read,User');
    Route::post('/users', [UserController::class, 'store'])->middleware('ability:create,User');
    Route::get('/users/{id}', [UserController::class, 'show'])->whereNumber('id')->middleware('ability:read,User');
    Route::put('/users/{id}', [UserController::class, 'update'])->whereNumber('id')->middleware('ability:update,User');
    Route::patch('/users/{id}/status', [UserController::class, 'updateStatus'])->whereNumber('id')->middleware('ability:deactivate,User');
    Route::patch('/users/{id}/role', [UserController::class, 'assignRole'])->whereNumber('id')->middleware('ability:assign_role,User');

    Route::get('/roles', [RoleController::class, 'index'])->middleware('ability:read,Role');
    Route::post('/roles', [RoleController::class, 'store'])->middleware('ability:create,Role');
    Route::get('/roles/{id}', [RoleController::class, 'show'])->whereNumber('id')->middleware('ability:read,Role');
    Route::put('/roles/{id}', [RoleController::class, 'update'])->whereNumber('id')->middleware('ability:update,Role');
    Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->whereNumber('id')->middleware('ability:delete,Role');
    Route::put('/roles/{id}/permissions', [RoleController::class, 'syncPermissions'])->whereNumber('id')->middleware('ability:assign_permissions,Role');

    Route::get('/permissions', [PermissionController::class, 'index'])->middleware('ability:read,Permission');
});
