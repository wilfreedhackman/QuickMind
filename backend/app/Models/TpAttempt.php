<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property int $tp_exercise_id
 * @property string $submitted_sql
 * @property bool $is_correct
 * @property int $hints_used
 * @property int $points
 * @property int $duration_ms
 * @property string|null $error_message
 */
class TpAttempt extends Model
{
    protected $fillable = ['user_id', 'tp_exercise_id', 'submitted_sql', 'is_correct', 'hints_used', 'points', 'duration_ms', 'error_message'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }
}
