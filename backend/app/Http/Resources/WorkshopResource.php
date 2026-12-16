<?php

namespace App\Http\Resources;

use App\Models\Workshop;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation publique d'un workshop.
 * Contrat : docs/api/openapi.yaml#/components/schemas/Workshop (clés en camelCase).
 * `progress` vaut null sans session (le contrôleur charge completed_lessons_count sinon).
 *
 * @mixin Workshop
 */
class WorkshopResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'lessonsCount' => (int) ($this->lessons_count ?? 0),
            'quizQuestionsCount' => (int) ($this->quiz_questions_count ?? 0),
            'qaCardsCount' => (int) ($this->qa_cards_count ?? 0),
            'durationMinutes' => $this->duration_minutes,
            'gradient' => $this->gradient->value,
            'illustration' => $this->illustration->value,
            'isMine' => $this->owner_id !== null && $this->owner_id === $request->user('sanctum')?->getAuthIdentifier(),
            'isPublic' => (bool) $this->is_public,
            'author' => $this->owner_id === null ? null : $this->whenLoaded('owner', fn () => $this->owner?->name),
            'progress' => array_key_exists('completed_lessons_count', $this->getAttributes())
                ? ['completedLessons' => (int) $this->completed_lessons_count]
                : null,
        ];
    }
}
