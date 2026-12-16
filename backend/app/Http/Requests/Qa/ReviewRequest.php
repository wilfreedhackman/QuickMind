<?php

namespace App\Http\Requests\Qa;

use App\Enums\QaVerdict;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['verdict' => ['required', Rule::enum(QaVerdict::class)]];
    }
}
