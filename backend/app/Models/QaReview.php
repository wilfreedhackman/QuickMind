<?php

namespace App\Models;

use App\Enums\QaVerdict;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $qa_card_id
 * @property QaVerdict $verdict
 * @property Carbon $reviewed_at
 * @property Carbon|null $next_review_on
 */
class QaReview extends Model
{
    protected $fillable = ['user_id', 'qa_card_id', 'verdict', 'reviewed_at', 'next_review_on'];

    protected function casts(): array
    {
        return [
            'verdict' => QaVerdict::class,
            'reviewed_at' => 'datetime',
            'next_review_on' => 'date',
        ];
    }
}
