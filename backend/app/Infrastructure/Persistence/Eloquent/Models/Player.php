<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Player extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'external_id',
        'name',
        'position',
        'shirt_number',
        'date_of_birth',
        'nationality',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'external_id' => 'integer',
            'shirt_number' => 'integer',
            'date_of_birth' => 'date',
        ];
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_player')
            ->withPivot(['position', 'shirt_number', 'synced_at'])
            ->withTimestamps();
    }
}
