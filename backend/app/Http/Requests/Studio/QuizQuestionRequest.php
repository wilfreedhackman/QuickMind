<?php

namespace App\Http\Requests\Studio;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class QuizQuestionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'prompt' => [$required, 'string', 'max:300'],
            'explanation' => [$required, 'string', 'max:1000'],
            'isDailyPool' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:1'],
            'options' => [$required, 'array', 'min:2', 'max:6'],
            'options.*.id' => ['sometimes', 'nullable', 'integer'],
            'options.*.label' => ['required', 'string', 'max:200'],
            'options.*.isCorrect' => ['required', 'boolean'],
        ];
    }

    /**
     * Exactement une bonne réponse par question (QCM à choix unique).
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $options = $this->input('options');
                if (! is_array($options)) {
                    return;
                }
                $correct = count(array_filter($options, fn ($o) => is_array($o) && filter_var($o['isCorrect'] ?? false, FILTER_VALIDATE_BOOL)));
                if ($correct !== 1) {
                    $validator->errors()->add('options', 'Coche exactement une bonne réponse.');
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['prompt' => 'question', 'explanation' => 'explication', 'options' => 'propositions', 'options.*.label' => 'proposition'];
    }
}
