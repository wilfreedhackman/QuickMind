<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Contrat : docs/api/openapi.yaml#/components/schemas/User
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'initials' => $this->initials(),
            'role' => $this->role->value,
            'cohort' => $this->cohort?->name,
            'theme' => $this->theme,
            'dailyGoalMinutes' => $this->daily_goal_minutes,
            'reminderTime' => $this->reminder_time ? substr($this->reminder_time, 0, 5) : null,
        ];
    }
}
