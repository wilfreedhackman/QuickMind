<?php

namespace App\Http\Resources\Studio;

use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Question de quiz AVEC la bonne réponse : réservée à l’auteur du workshop (WorkshopPolicy).
 *
 * @mixin QuizQuestion
 */
class StudioQuizQuestionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'position' => $this->position,
            'prompt' => $this->prompt,
            'explanation' => $this->explanation,
            'isDailyPool' => (bool) $this->is_daily_pool,
            'options' => $this->options->map(fn (QuizOption $o) => [
                'id' => $o->id,
                'label' => $o->label,
                'isCorrect' => (bool) $o->is_correct,
            ])->values(),
        ];
    }
}
