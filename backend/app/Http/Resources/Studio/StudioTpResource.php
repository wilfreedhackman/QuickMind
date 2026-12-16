<?php

namespace App\Http\Resources\Studio;

use App\Models\Tp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un de mes TP SQL, vu par son auteur. Contrat : #/components/schemas/StudioTp
 *
 * @mixin Tp
 */
class StudioTpResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'summary' => $this->summary,
            'difficulty' => $this->difficulty,
            'durationMinutes' => $this->duration_minutes,
            'exercisesCount' => (int) ($this->exercises_count ?? $this->exercises()->count()),
            'isPublic' => (bool) $this->is_public,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
