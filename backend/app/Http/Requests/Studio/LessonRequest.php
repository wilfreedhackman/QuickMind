<?php

namespace App\Http\Requests\Studio;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LessonRequest extends FormRequest
{
    public const KINDS = ['cours', 'exercice', 'atelier', 'cas'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'title' => [$required, 'string', 'max:160'],
            'kind' => [$required, Rule::in(self::KINDS)],
            'durationMinutes' => [$required, 'integer', 'min:1', 'max:600'],
            'contentMd' => [$required, 'string', 'max:50000'],
            'position' => ['sometimes', 'integer', 'min:1'],
            'published' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['title' => 'titre', 'kind' => 'type', 'durationMinutes' => 'durée', 'contentMd' => 'contenu'];
    }

    /** @return array<string, mixed> */
    public function toModelAttributes(): array
    {
        $out = [];
        foreach (['title' => 'title', 'kind' => 'kind', 'durationMinutes' => 'duration_minutes', 'contentMd' => 'content_md'] as $input => $column) {
            if ($this->has($input)) {
                $out[$column] = $this->validated($input);
            }
        }
        if ($this->has('published')) {
            $out['published_at'] = $this->boolean('published') ? now() : null;
        }

        return $out;
    }
}
