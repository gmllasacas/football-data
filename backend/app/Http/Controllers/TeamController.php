<?php

namespace App\Http\Controllers;

use App\Application\Queries\Football\GetTeamDetailHandler;
use App\Application\Queries\Football\ListTeamsHandler;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\Http\Resources\TeamResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function index(Request $request, ListTeamsHandler $handler): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $page = max(1, (int) $request->query('page', 1));

        $filters = [
            'search' => $request->query('search'),
            'competition_code' => $request->query('competition_code'),
            'sort_by' => $request->query('sort_by', 'name'),
            'sort_dir' => $request->query('sort_dir', 'asc'),
        ];

        $paginator = $handler->handle($filters, $perPage, $page);

        return ApiResponse::paginated(
            paginator: $paginator,
            items: TeamResource::collection($paginator->getCollection())->resolve($request),
            message: 'Listado de equipos obtenido correctamente.',
            meta: [
                'source' => 'database',
                'filters' => $filters,
            ],
        );
    }

    public function show(Request $request, string $team_id, GetTeamDetailHandler $handler): JsonResponse
    {
        if (! ctype_digit($team_id)) {
            throw new ResourceNotFoundException('El equipo solicitado no existe.');
        }

        $team = $handler->handle((int) $team_id);

        return ApiResponse::success(
            data: (new TeamResource($team))->resolve($request),
            message: 'Detalle del equipo obtenido correctamente.',
            meta: ['source' => 'database'],
        );
    }
}
