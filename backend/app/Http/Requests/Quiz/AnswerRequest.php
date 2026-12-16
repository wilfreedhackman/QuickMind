<?php

namespace App\Http\Requests\Quiz;

use Illuminate\Foundation\Http\FormRequest;

class AnswerRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'questionId' => ['required', 'integer'],
            'optionId' => ['required', 'integer'],
        ];
    }
}
