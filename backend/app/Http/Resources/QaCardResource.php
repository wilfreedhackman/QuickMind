<?php

namespace App\Http\Resources;

use App\Models\QaCard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Contrat : #/components/schemas/QaCard
 *
 * @mixin QaCard
 */
class QaCardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $last = $this->relationLoaded('reviews') ? $this->reviews->first() : null;

        return [
            'id' => $this->id,
            'position' => $this->position,
            'shortTitle' => $this->short_title,
            'question' => $this->question,
            'hint' => $this->hint,
            'answerMd' => $this->answer_md,
            'codeExample' => $this->code_example,
            'codeLanguage' => $this->code_language,
            'lastVerdict' => $last?->verdict->value,
            'dueForReview' => $last !== null && $last->next_review_on !== null && $last->next_review_on->lte(now()),
        ];
    }
}
