<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $workshop_id null = défi du jour
 * @property list<int> $question_ids
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 * @property int $score
 * @property int $max_score
 * @property-read Workshop|null $workshop
 */
class QuizAttempt extends Model
{
    public const TIME_LIMIT_PER_QUESTION = 30;

    protected $fillable = ['user_id', 'workshop_id', 'question_ids', 'started_at', 'finished_at', 'score', 'max_score'];

    protected function casts(): array
    {
        return [
            'question_ids' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function isDaily(): bool
    {
        return $this->workshop_id === null;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Workshop, $this> */
    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    /** @return HasMany<QuizAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class);
    }
}
