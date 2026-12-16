<?php

namespace App\Http\Requests\Studio;

use App\Enums\GlassIllustration;
use App\Enums\WorkshopGradient;
use App\Models\Workshop;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Création (POST) ou modification partielle (PATCH) d'un workshop. */
class WorkshopRequest extends FormRequest
{
    public const CATEGORIES = ['donnees', 'algo', 'reseaux', 'ia', 'securite'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';
        $workshop = $this->route('workshop');
        $ignoreId = $workshop instanceof Workshop ? $workshop->id : null;

        return [
            'title' => [$required, 'string', 'max:120'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('workshops', 'slug')->ignore($ignoreId)],
            'description' => [$required, 'string', 'max:500'],
            'category' => [$required, Rule::in(self::CATEGORIES)],
            'gradient' => [$required, Rule::enum(WorkshopGradient::class)],
            'illustration' => [$required, Rule::enum(GlassIllustration::class)],
            'durationMinutes' => [$required, 'integer', 'min:5', 'max:6000'],
            'position' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'published' => ['sometimes', 'boolean'],
            'isPublic' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Lettres minuscules, chiffres et tirets uniquement (ex. docker-conteneurs).',
            'slug.unique' => 'Ce lien est déjà utilisé par un autre workshop.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['title' => 'titre', 'category' => 'catégorie', 'gradient' => 'dégradé', 'durationMinutes' => 'durée'];
    }

    /** @return array<string, mixed> colonnes du modèle (sans la publication) */
    public function toModelAttributes(): array
    {
        $map = [
            'title' => 'title', 'slug' => 'slug', 'description' => 'description', 'category' => 'category',
            'gradient' => 'gradient', 'illustration' => 'illustration', 'durationMinutes' => 'duration_minutes', 'position' => 'position', 'isPublic' => 'is_public',
        ];
        $out = [];
        foreach ($map as $input => $column) {
            if ($this->has($input)) {
                $out[$column] = $this->validated($input);
            }
        }

        return $out;
    }
}
