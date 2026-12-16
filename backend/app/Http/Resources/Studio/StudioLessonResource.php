<?php

namespace App\Http\Resources\Studio;

use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Lesson */
class StudioLessonResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'position' => $this->position,
            'title' => $this->title,
            'kind' => $this->kind,
            'durationMinutes' => $this->duration_minutes,
            'contentMd' => $this->content_md,
            'published' => $this->published_at !== null && $this->published_at->isPast(),
        ];
    }
}
