<?php

namespace App\Http\Resources;

use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Quiz démarré : questions et propositions SANS les bonnes réponses.
 * Contrat : #/components/schemas/QuizAttempt
 *
 * @mixin QuizAttempt
 */
class QuizAttemptResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $questions = QuizQuestion::with('options')->whereIn('id', $this->question_ids)->get()->keyBy('id');

        return [
            'id' => $this->id,
            'isDaily' => $this->isDaily(),
            'workshop' => $this->workshop ? [
                'slug' => $this->workshop->slug,
                'title' => $this->workshop->title,
                'gradient' => $this->workshop->gradient->value,
                'illustration' => $this->workshop->illustration->value,
            ] : null,
            'timeLimitSeconds' => count($this->question_ids) * QuizAttempt::TIME_LIMIT_PER_QUESTION,
            'questions' => collect($this->question_ids)
                ->map(fn (int $id) => $questions->get($id))
                ->filter()
                ->map(fn (QuizQuestion $q) => [
                    'id' => $q->id,
                    'prompt' => $q->prompt,
                    'options' => $q->options->map(fn (QuizOption $o) => ['id' => $o->id, 'label' => $o->label])->values(),
                ])->values(),
        ];
    }
}
