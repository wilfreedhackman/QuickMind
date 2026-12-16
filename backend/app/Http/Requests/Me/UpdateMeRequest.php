<?php

namespace App\Http\Requests\Me;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMeRequest extends FormRequest
{
    public const THEMES = ['nuit', 'lin', 'ocean', 'aurore', 'menthe'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'theme' => ['sometimes', Rule::in(self::THEMES)],
            'dailyGoalMinutes' => ['sometimes', 'integer', 'min:5', 'max:240'],
            'reminderTime' => ['sometimes', 'nullable', 'date_format:H:i'],
        ];
    }

    /** @return array<string, mixed> attributs du modèle */
    public function toModelAttributes(): array
    {
        $map = ['name' => 'name', 'theme' => 'theme', 'dailyGoalMinutes' => 'daily_goal_minutes', 'reminderTime' => 'reminder_time'];
        $out = [];
        foreach ($map as $input => $column) {
            if ($this->has($input)) {
                $out[$column] = $this->validated($input);
            }
        }

        return $out;
    }
}
