<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Ports\TeamRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Team;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentTeamRepository implements TeamRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        $query = Team::query()
            ->with('competitions')
            ->withCount('players');

        if (! empty($filters['search'])) {
            $search = (string) $filters['search'];
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('short_name', 'like', "%{$search}%")
                    ->orWhere('tla', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['competition_code'])) {
            $code = strtoupper((string) $filters['competition_code']);
            $query->whereHas('competitions', function ($competitionQuery) use ($code): void {
                $competitionQuery->where('code', $code);
            });
        }

        $allowedSorts = ['id', 'name', 'founded', 'tla'];
        $sortBy = in_array($filters['sort_by'] ?? 'name', $allowedSorts, true) ? (string) $filters['sort_by'] : 'name';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($sortBy, $sortDir)
            ->paginate(perPage: $perPage, page: $page);
    }

    public function findByIdWithRelations(int $id): ?Team
    {
        return Team::query()
            ->withCount('players')
            ->with([
                'competitions' => fn ($query) => $query->orderBy('name'),
                'players' => fn ($query) => $query->orderBy('team_player.shirt_number')->orderBy('players.name'),
            ])
            ->find($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertByExternalId(int $externalId, array $attributes): Team
    {
        return Team::updateOrCreate(
            ['external_id' => $externalId],
            $attributes
        );
    }
}
