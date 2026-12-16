<?php

namespace App\Models;

use App\Enums\GlassIllustration;
use App\Enums\WorkshopGradient;
use Database\Factories\WorkshopFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Un workshop = un parcours de révision (leçons, quiz, Q&R pas à pas).
 *
 * @property int $id
 * @property int|null $owner_id
 * @property bool $is_public
 * @property-read User|null $owner
 * @property string $slug
 * @property string $title
 * @property string $description
 * @property string $category
 * @property WorkshopGradient $gradient
 * @property GlassIllustration $illustration
 * @property int $duration_minutes
 * @property int $position
 * @property Carbon|null $published_at
 * @property int|null $lessons_count
 * @property int|null $completed_lessons_count
 */
class Workshop extends Model
{
    /** @use HasFactory<WorkshopFactory> */
    use HasFactory;

    protected $fillable = [
        'owner_id', 'is_public', 'slug', 'title', 'description', 'category', 'gradient', 'illustration',
        'duration_minutes', 'position', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'gradient' => WorkshopGradient::class,
            'illustration' => GlassIllustration::class,
            'published_at' => 'datetime',
            'is_public' => 'boolean',
        ];
    }

    /** @param  Builder<Workshop>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /**
     * Le catalogue « Workshops » d'un utilisateur : les exemples de la plateforme
     * (owner_id NULL) et ses propres cours publiés. C'est aussi la réserve du défi du jour.
     *
     * @param  Builder<Workshop>  $query
     */
    public function scopeCatalogFor(Builder $query, ?User $user): void
    {
        $query->published()->where(fn (Builder $q) => $q->whereNull('owner_id')
            ->when($user, fn (Builder $q) => $q->orWhere('owner_id', $user->id)));
    }

    /**
     * Ce qu'un utilisateur peut ouvrir et réviser : son catalogue, plus les cours que leurs
     * auteurs ont mis dans l'espace public. Les cours privés des autres restent introuvables.
     *
     * @param  Builder<Workshop>  $query
     */
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        $query->published()->where(fn (Builder $q) => $q->whereNull('owner_id')->orWhere('is_public', true)
            ->when($user, fn (Builder $q) => $q->orWhere('owner_id', $user->id)));
    }

    /**
     * Espace public : cours partagés par les utilisateurs (pas les exemples de la plateforme).
     *
     * @param  Builder<Workshop>  $query
     */
    public function scopeInPublicSpace(Builder $query): void
    {
        $query->published()->where('is_public', true)->whereNotNull('owner_id');
    }

    public function isVisibleTo(?User $user): bool
    {
        return $this->isPublished() && ($this->owner_id === null || $this->is_public || $this->owner_id === $user?->id);
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->isPast();
    }

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('position');
    }

    /** @return HasMany<QuizQuestion, $this> */
    public function quizQuestions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position');
    }

    /** @return HasMany<QaCard, $this> */
    public function qaCards(): HasMany
    {
        return $this->hasMany(QaCard::class)->orderBy('position');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
