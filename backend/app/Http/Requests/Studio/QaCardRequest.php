<?php

namespace App\Http\Requests\Studio;

use Illuminate\Foundation\Http\FormRequest;

class QaCardRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'shortTitle' => [$required, 'string', 'max:60'],
            'question' => [$required, 'string', 'max:300'],
            'hint' => [$required, 'string', 'max:300'],
            'answerMd' => [$required, 'string', 'max:10000'],
            'codeExample' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'codeLanguage' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/^[a-z0-9+#-]+$/'],
            'position' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['shortTitle' => 'titre court', 'answerMd' => 'réponse', 'codeExample' => 'exemple de code', 'codeLanguage' => 'langage'];
    }

    /** @return array<string, mixed> */
    public function toModelAttributes(): array
    {
        $map = ['shortTitle' => 'short_title', 'question' => 'question', 'hint' => 'hint', 'answerMd' => 'answer_md', 'codeExample' => 'code_example', 'codeLanguage' => 'code_language'];
        $out = [];
        foreach ($map as $input => $column) {
            if ($this->has($input)) {
                $out[$column] = $this->validated($input);
            }
        }

        return $out;
    }
}
