<?php

namespace App\Http\Resources;

use App\Infrastructure\Persistence\Eloquent\Models\Competition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Competition */
class CompetitionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'external_id' => $this->external_id,
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'emblem_url' => $this->emblem_url,
            'area_name' => $this->area_name,
            'area_code' => $this->area_code,
            'current_season_start' => $this->current_season_start?->format('Y-m-d'),
            'current_season_end' => $this->current_season_end?->format('Y-m-d'),
            'last_synced_at' => $this->last_synced_at?->toIso8601String(),
            'is_imported' => $this->last_synced_at !== null,
            'teams_count' => $this->whenCounted('teams'),
            'teams' => TeamResource::collection($this->whenLoaded('teams')),
        ];
    }
}
