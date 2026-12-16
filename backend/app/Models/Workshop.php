<?php

namespace App\Models;

use App\Enums\GlassIllustration;
use App\Enums\WorkshopGradient;
use Database\Factories\WorkshopFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Un workshop = un parcours de révision (leçons, quiz, Q&R pas à pas).
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $description
 * @property string $category
 * @property WorkshopGradient $gradient
 * @property GlassIllustration $illustration
 * @property int $duration_minutes
 * @property int $position
 */
class Workshop extends Model
{
    /** @use HasFactory<WorkshopFactory> */
    use HasFactory;

    protected $fillable = [
        'slug', 'title', 'description', 'category', 'gradient', 'illustration',
        'duration_minutes', 'position', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'gradient' => WorkshopGradient::class,
            'illustration' => GlassIllustration::class,
            'published_at' => 'datetime',
        ];
    }

    /** @param  Builder<Workshop>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
