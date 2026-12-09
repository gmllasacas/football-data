<?php

namespace App\Http\Resources;

use App\Infrastructure\Persistence\Eloquent\Models\Player;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Player */
class PlayerResource extends JsonResource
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
            'position' => $this->pivot?->position ?? $this->position,
            'shirt_number' => $this->pivot?->shirt_number ?? $this->shirt_number,
            'date_of_birth' => $this->date_of_birth?->format('Y-m-d'),
            'nationality' => $this->nationality,
            'teams' => TeamResource::collection($this->whenLoaded('teams')),
        ];
    }
}
