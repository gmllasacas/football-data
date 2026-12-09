<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Ports\PlayerRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Player;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentPlayerRepository implements PlayerRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        $query = Player::query()->with('teams');

        if (! empty($filters['search'])) {
            $search = (string) $filters['search'];
            $query->where('name', 'like', "%{$search}%");
        }

        if (! empty($filters['team_id'])) {
            $teamId = (int) $filters['team_id'];
            $query->whereHas('teams', function ($teamQuery) use ($teamId): void {
                $teamQuery->where('teams.id', $teamId);
            });
        }

        if (! empty($filters['competition_code'])) {
            $code = strtoupper((string) $filters['competition_code']);
            $query->whereHas('teams.competitions', function ($competitionQuery) use ($code): void {
                $competitionQuery->where('competitions.code', $code);
            });
        }

        if (! empty($filters['position'])) {
            $position = (string) $filters['position'];
            $query->where('position', 'like', "%{$position}%");
        }

        if (! empty($filters['nationality'])) {
            $nationality = (string) $filters['nationality'];
            $query->where('nationality', 'like', "%{$nationality}%");
        }

        $allowedSorts = ['id', 'name', 'position', 'shirt_number'];
        $sortBy = in_array($filters['sort_by'] ?? 'name', $allowedSorts, true) ? (string) $filters['sort_by'] : 'name';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($sortBy, $sortDir)
            ->paginate(perPage: $perPage, page: $page);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertByExternalId(int $externalId, array $attributes): Player
    {
        return Player::updateOrCreate(
            ['external_id' => $externalId],
            $attributes
        );
    }
}
