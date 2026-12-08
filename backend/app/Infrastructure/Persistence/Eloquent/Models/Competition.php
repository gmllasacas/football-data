<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Competition extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'external_id',
        'code',
        'name',
        'type',
        'emblem_url',
        'area_name',
        'area_code',
        'current_season_start',
        'current_season_end',
        'last_synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'external_id' => 'integer',
            'current_season_start' => 'date',
            'current_season_end' => 'date',
            'last_synced_at' => 'datetime',
        ];
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'competition_team')
            ->withPivot(['season_year'])
            ->withTimestamps();
    }
}
