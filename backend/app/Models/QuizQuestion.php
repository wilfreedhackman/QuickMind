<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $workshop_id
 * @property string $prompt
 * @property string $explanation
 * @property int $position
 * @property bool $is_daily_pool
 */
class QuizQuestion extends Model
{
    protected $fillable = ['workshop_id', 'prompt', 'explanation', 'position', 'is_daily_pool'];

    protected function casts(): array
    {
        return ['is_daily_pool' => 'boolean'];
    }

    /** @return BelongsTo<Workshop, $this> */
    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    /** @return HasMany<QuizOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(QuizOption::class)->orderBy('id');
    }
}
