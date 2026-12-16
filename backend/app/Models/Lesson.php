<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workshop_id
 * @property int $position
 * @property string $title
 * @property string $kind
 * @property int $duration_minutes
 * @property string $content_md
 * @property Carbon|null $published_at
 * @property-read Workshop $workshop
 */
class Lesson extends Model
{
    protected $fillable = ['workshop_id', 'position', 'title', 'kind', 'duration_minutes', 'content_md', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /** @param  Builder<Lesson>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** @return BelongsTo<Workshop, $this> */
    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    /** @return HasMany<LessonProgress, $this> */
    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /** « exercice » et « atelier » comptent comme pratique dans le graphique de l'accueil. */
    public function timeKind(): string
    {
        return in_array($this->kind, ['exercice', 'atelier'], true) ? 'pratique' : 'theorie';
    }
}
