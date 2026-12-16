<?php

namespace App\Http\Resources\Studio;

use App\Models\QaCard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin QaCard */
class StudioQaCardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'position' => $this->position,
            'shortTitle' => $this->short_title,
            'question' => $this->question,
            'hint' => $this->hint,
            'answerMd' => $this->answer_md,
            'codeExample' => $this->code_example,
            'codeLanguage' => $this->code_language,
        ];
    }
}
