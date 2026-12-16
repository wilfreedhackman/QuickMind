<?php

namespace App\Http\Requests\Studio;

use App\Services\WorkshopMarkdown\WorkshopMarkdownParser;
use Illuminate\Foundation\Http\FormRequest;

/** Contenu du fichier .md (lu dans le navigateur, ou collé). */
class ImportWorkshopRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'markdown' => ['required', 'string', 'max:'.WorkshopMarkdownParser::MAX_LENGTH],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'markdown.required' => 'Le fichier est vide.',
            'markdown.max' => 'Le fichier est trop long (500 000 caractères au plus).',
        ];
    }
}
