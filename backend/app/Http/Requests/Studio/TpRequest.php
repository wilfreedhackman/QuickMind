<?php

namespace App\Http\Requests\Studio;

use Illuminate\Foundation\Http\FormRequest;

/** Réglages d'un de mes TP SQL : pour l'instant, le partage dans l'espace public. */
class TpRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['isPublic' => ['required', 'boolean']];
    }
}
