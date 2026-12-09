<?php

namespace App\Http\Resources;

use App\Infrastructure\Persistence\Eloquent\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Team */
class TeamResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'external_id' => $this->external_id,
            'name' => $this->name,
            'short_name' => $this->short_name,
            'tla' => $this->tla,
            'crest_url' => $this->crest_url,
            'address' => $this->address,
            'website' => $this->website,
            'founded' => $this->founded,
            'club_colors' => $this->club_colors,
            'venue' => $this->venue,
            'players_count' => $this->whenCounted('players'),
            'competitions' => CompetitionResource::collection($this->whenLoaded('competitions')),
            'players' => PlayerResource::collection($this->whenLoaded('players')),
        ];
    }
}
