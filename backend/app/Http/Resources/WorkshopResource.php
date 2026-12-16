<?php

namespace App\Http\Resources;

use App\Models\Workshop;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation publique d'un workshop.
 * Contrat : docs/api/openapi.yaml#/components/schemas/Workshop (clés en camelCase).
 *
 * @mixin Workshop
 */
class WorkshopResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'lessonsCount' => (int) ($this->lessons_count ?? 0),
            'durationMinutes' => $this->duration_minutes,
            'gradient' => $this->gradient->value,
            'illustration' => $this->illustration->value,
            'progress' => null, // Rempli quand le module Progression sera livré.
        ];
    }
}
