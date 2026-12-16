<?php

namespace App\Models;

use App\Enums\CheckMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tp_id
 * @property int $position
 * @property string $title
 * @property string $instructions
 * @property string $solution_sql Secret : jamais exposé.
 * @property CheckMode $check_mode
 * @property list<string> $hints
 * @property int $max_points
 * @property-read Tp $tp
 */
class TpExercise extends Model
{
    protected $fillable = ['tp_id', 'position', 'title', 'instructions', 'solution_sql', 'check_mode', 'hints', 'max_points'];

    protected $hidden = ['solution_sql'];

    protected function casts(): array
    {
        return ['check_mode' => CheckMode::class, 'hints' => 'array'];
    }

    /** @return BelongsTo<Tp, $this> */
    public function tp(): BelongsTo
    {
        return $this->belongsTo(Tp::class);
    }
}
