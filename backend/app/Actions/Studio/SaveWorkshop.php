<?php

namespace App\Actions\Studio;

use App\Models\User;
use App\Models\Workshop;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Crée ou met à jour un workshop ; gère le lien (slug) et la publication. */
class SaveWorkshop
{
    /** @param  array<string, mixed>  $attributes */
    public function handle(?Workshop $workshop, array $attributes, ?bool $published, ?User $owner = null): Workshop
    {
        $workshop ??= new Workshop([
            'owner_id' => $owner?->id,
            'position' => (int) Workshop::query()->where('owner_id', $owner?->id)->max('position') + 1,
        ]);

        if (empty($attributes['slug']) && ! $workshop->exists) {
            $attributes['slug'] = $this->uniqueSlug((string) $attributes['title']);
        } elseif (array_key_exists('slug', $attributes) && empty($attributes['slug'])) {
            unset($attributes['slug']);
        }

        $workshop->fill($attributes);

        if ($published === true && ! $workshop->isPublished()) {
            $empty = ! $workshop->exists || ($workshop->lessons()->published()->doesntExist()
                && $workshop->quizQuestions()->doesntExist() && $workshop->qaCards()->doesntExist());
            if ($empty) {
                throw ValidationException::withMessages(['published' => 'Ajoute au moins une leçon, une question ou une carte avant de publier.']);
            }
            $workshop->published_at = now();
        } elseif ($published === false) {
            $workshop->published_at = null;
        }

        $workshop->save();

        return $workshop;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'workshop';
        $slug = $base;
        for ($i = 2; Workshop::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
