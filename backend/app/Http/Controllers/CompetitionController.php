<?php

namespace App\Http\Controllers;

use App\Application\Queries\Football\GetCompetitionDetailHandler;
use App\Application\Queries\Football\GetImportStatusHandler;
use App\Application\Queries\Football\ListCompetitionsHandler;
use App\Http\Resources\CompetitionResource;
use App\Http\Resources\ImportJobResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompetitionController extends Controller
{
    public function index(Request $request, ListCompetitionsHandler $handler): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $page = max(1, (int) $request->query('page', 1));
        $refresh = filter_var($request->query('refresh', false), FILTER_VALIDATE_BOOLEAN);

        $filters = [
            'search' => $request->query('search'),
            'type' => $request->query('type'),
            'area' => $request->query('area'),
            'imported_only' => $request->query('imported_only'),
        ];

        $result = $handler->handle($request->user(), $filters, $perPage, $page, $refresh);
        $paginator = $result['paginator'];

        $meta = array_filter([
            'source' => $result['source'],
            'cached_at' => $result['cached_at'],
            'upstream_warning' => $result['upstream_warning'],
            'filters' => $filters,
        ], static fn (mixed $value): bool => $value !== null);

        return ApiResponse::paginated(
            paginator: $paginator,
            items: CompetitionResource::collection($paginator->getCollection())->resolve($request),
            message: 'Listado de competiciones obtenido correctamente.',
            meta: $meta,
        );
    }

    public function show(Request $request, string $competition_id, GetCompetitionDetailHandler $handler): JsonResponse
    {
        $refresh = filter_var($request->query('refresh', false), FILTER_VALIDATE_BOOLEAN);
        $result = $handler->handle($request->user(), $competition_id, $refresh);

        return ApiResponse::success(
            data: (new CompetitionResource($result['competition']))->resolve($request),
            message: 'Detalle de competición obtenido correctamente.',
            meta: $result['meta'],
        );
    }

    public function importStatus(Request $request, string $competition_id, GetImportStatusHandler $handler): JsonResponse
    {
        $importJob = $handler->handle($competition_id);

        return ApiResponse::success(
            data: (new ImportJobResource($importJob))->resolve($request),
            message: 'Estado de importación obtenido correctamente.',
        );
    }
}
