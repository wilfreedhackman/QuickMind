<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $workshop_id
 * @property int $position
 * @property string $short_title
 * @property string $question
 * @property string $hint
 * @property string $answer_md
 * @property string|null $code_example
 * @property string|null $code_language
 */
class QaCard extends Model
{
    protected $fillable = ['workshop_id', 'position', 'short_title', 'question', 'hint', 'answer_md', 'code_example', 'code_language'];

    /** @return BelongsTo<Workshop, $this> */
    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    /** @return HasMany<QaReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(QaReview::class);
    }
}
