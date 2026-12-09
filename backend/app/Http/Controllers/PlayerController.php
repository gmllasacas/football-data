<?php

namespace App\Http\Controllers;

use App\Application\Queries\Football\ListPlayersHandler;
use App\Http\Resources\PlayerResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlayerController extends Controller
{
    public function index(Request $request, ListPlayersHandler $handler): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $page = max(1, (int) $request->query('page', 1));

        $filters = [
            'search' => $request->query('search'),
            'team_id' => $request->query('team_id'),
            'competition_code' => $request->query('competition_code'),
            'position' => $request->query('position'),
            'nationality' => $request->query('nationality'),
            'sort_by' => $request->query('sort_by', 'name'),
            'sort_dir' => $request->query('sort_dir', 'asc'),
        ];

        $paginator = $handler->handle($filters, $perPage, $page);

        return ApiResponse::paginated(
            paginator: $paginator,
            items: PlayerResource::collection($paginator->getCollection())->resolve($request),
            message: 'Listado de jugadores obtenido correctamente.',
            meta: [
                'source' => 'database',
                'filters' => $filters,
            ],
        );
    }
}
