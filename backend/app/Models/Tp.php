<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * TP SQL : un jeu de données (schéma + données) et des exercices.
 *
 * @property int $id
 * @property string $code
 * @property string $slug
 * @property string $title
 * @property string $summary
 * @property int $difficulty
 * @property int $duration_minutes
 * @property string $schema_sql
 * @property string $seed_sql
 * @property int $position
 * @property Carbon|null $published_at
 * @property int|null $unlocks_after_tp_id
 * @property int|null $owner_id
 * @property bool $is_public
 * @property-read User|null $owner
 */
class Tp extends Model
{
    protected $fillable = [
        'code', 'slug', 'title', 'summary', 'difficulty', 'duration_minutes',
        'schema_sql', 'seed_sql', 'position', 'published_at', 'unlocks_after_tp_id',
        'owner_id', 'is_public',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'is_public' => 'boolean'];
    }

    /** @param  Builder<Tp>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /**
     * TP de la liste « TP SQL » : ceux de la plateforme et les miens (comme les workshops).
     *
     * @param  Builder<Tp>  $query
     */
    public function scopeCatalogFor(Builder $query, ?User $user): void
    {
        $query->published()->where(fn (Builder $q) => $q->whereNull('owner_id')
            ->when($user, fn (Builder $q) => $q->orWhere('owner_id', $user->id)));
    }

    /**
     * Espace public : TP partagés par leurs auteurs.
     *
     * @param  Builder<Tp>  $query
     */
    public function scopeInPublicSpace(Builder $query): void
    {
        $query->published()->where('is_public', true)->whereNotNull('owner_id');
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->isPast();
    }

    /** Plateforme, partagé, ou le mien : les TP privés des autres restent introuvables (404). */
    public function isVisibleTo(?User $user): bool
    {
        return $this->isPublished() && ($this->owner_id === null || $this->is_public || $this->owner_id === $user?->id);
    }

    /**
     * Nom du schéma PostgreSQL du TP dans la base bac à sable.
     * TP d'un utilisateur : « tp_u<id> », possédé par son propre rôle (SandboxTpLoader).
     */
    public function sandboxSchema(): string
    {
        return $this->owner_id !== null ? 'tp_u'.$this->id : 'tp_'.str_replace('-', '_', $this->slug);
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<TpExercise, $this> */
    public function exercises(): HasMany
    {
        return $this->hasMany(TpExercise::class)->orderBy('position');
    }

    /** @return BelongsTo<Tp, $this> */
    public function prerequisite(): BelongsTo
    {
        return $this->belongsTo(Tp::class, 'unlocks_after_tp_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
