<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Ports\CompetitionRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Competition;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentCompetitionRepository implements CompetitionRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        $query = Competition::query()->withCount('teams');

        if (! empty($filters['search'])) {
            $search = (string) $filters['search'];
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['type'])) {
            $query->where('type', strtoupper((string) $filters['type']));
        }

        if (! empty($filters['area'])) {
            $area = (string) $filters['area'];
            $query->where(function ($subQuery) use ($area): void {
                $subQuery->where('area_name', 'like', "%{$area}%")
                    ->orWhere('area_code', strtoupper($area));
            });
        }

        if (array_key_exists('imported_only', $filters) && $filters['imported_only'] !== null && $filters['imported_only'] !== '') {
            $importedOnly = filter_var($filters['imported_only'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($importedOnly === true) {
                $query->whereNotNull('last_synced_at');
            }
        }

        return $query->orderBy('name')->paginate(perPage: $perPage, page: $page);
    }

    public function findByCode(string $code): ?Competition
    {
        return Competition::query()
            ->withCount('teams')
            ->where('code', strtoupper($code))
            ->first();
    }

    public function findByCodeWithTeams(string $code): ?Competition
    {
        return Competition::query()
            ->withCount('teams')
            ->with(['teams' => fn ($query) => $query->withCount('players')->orderBy('name')])
            ->where('code', strtoupper($code))
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertByCode(string $code, array $attributes): Competition
    {
        return Competition::updateOrCreate(
            ['code' => strtoupper($code)],
            $attributes
        );
    }

    /**
     * @param  list<array<string, mixed>>  $competitions
     */
    public function syncManyBaseMetadata(array $competitions): void
    {
        foreach ($competitions as $competition) {
            if (empty($competition['code'])) {
                continue;
            }

            $code = strtoupper((string) $competition['code']);

            Competition::updateOrCreate(
                ['code' => $code],
                [
                    'external_id' => $competition['external_id'] ?? null,
                    'name' => $competition['name'],
                    'type' => $competition['type'] ?? null,
                    'emblem_url' => $competition['emblem_url'] ?? null,
                    'area_name' => $competition['area_name'] ?? null,
                    'area_code' => $competition['area_code'] ?? null,
                    'current_season_start' => $competition['current_season_start'] ?? null,
                    'current_season_end' => $competition['current_season_end'] ?? null,
                ]
            );
        }
    }
}
