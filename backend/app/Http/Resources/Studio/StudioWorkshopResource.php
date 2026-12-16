<?php

namespace App\Http\Resources\Studio;

use App\Models\Workshop;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Workshop vu par son auteur : brouillons compris, compteurs, et contenu complet
 * quand les relations sont chargées (écran d'édition).
 *
 * @mixin Workshop
 */
class StudioWorkshopResource extends JsonResource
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
            'gradient' => $this->gradient->value,
            'illustration' => $this->illustration->value,
            'durationMinutes' => $this->duration_minutes,
            'position' => $this->position,
            'published' => $this->isPublished(),
            'isPublic' => (bool) $this->is_public,
            'publishedAt' => $this->published_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
            'lessonsCount' => (int) ($this->lessons_count ?? $this->lessons()->count()),
            'quizQuestionsCount' => (int) ($this->quiz_questions_count ?? $this->quizQuestions()->count()),
            'qaCardsCount' => (int) ($this->qa_cards_count ?? $this->qaCards()->count()),
            'lessons' => StudioLessonResource::collection($this->whenLoaded('lessons')),
            'quizQuestions' => StudioQuizQuestionResource::collection($this->whenLoaded('quizQuestions')),
            'qaCards' => StudioQaCardResource::collection($this->whenLoaded('qaCards')),
        ];
    }
}
