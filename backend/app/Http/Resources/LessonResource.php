<?php

namespace App\Http\Resources;

use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Contrat : #/components/schemas/Lesson. `status` est fourni par le contrôleur.
 *
 * @mixin Lesson
 */
class LessonResource extends JsonResource
{
    public function __construct(Lesson $resource, private readonly string $status, private readonly ?int $nextPosition = null)
    {
        parent::__construct($resource);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'position' => $this->position,
            'title' => $this->title,
            'kind' => $this->kind,
            'durationMinutes' => $this->duration_minutes,
            'status' => $this->status,
            'contentMd' => $this->content_md,
            'workshop' => [
                'slug' => $this->workshop->slug,
                'title' => $this->workshop->title,
                'gradient' => $this->workshop->gradient->value,
                'illustration' => $this->workshop->illustration->value,
            ],
            'nextPosition' => $this->nextPosition,
        ];
    }
}
