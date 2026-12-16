<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Journal immuable des points (docs/03-modele-de-donnees.md).
 *
 * @property int $id
 * @property int $user_id
 * @property string $source_type lesson | quiz | daily | qa | tp
 * @property int|null $source_id
 * @property int $points
 * @property Carbon $occurred_at
 */
class PointEvent extends Model
{
    protected $fillable = ['user_id', 'source_type', 'source_id', 'points', 'occurred_at'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }
}
