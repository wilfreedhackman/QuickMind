<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $quiz_attempt_id
 * @property int $quiz_question_id
 * @property int $quiz_option_id
 * @property bool $is_correct
 * @property Carbon $answered_at
 */
class QuizAnswer extends Model
{
    protected $fillable = ['quiz_attempt_id', 'quiz_question_id', 'quiz_option_id', 'is_correct', 'answered_at'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean', 'answered_at' => 'datetime'];
    }
}
