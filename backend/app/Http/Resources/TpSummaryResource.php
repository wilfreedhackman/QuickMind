<?php

namespace App\Http\Resources;

use App\Models\Tp;
use App\Services\TpProgressService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Contrat : #/components/schemas/TpSummary
 *
 * @mixin Tp
 */
class TpSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $progress = app(TpProgressService::class);

        return [
            'id' => $this->id,
            'code' => $this->code,
            'slug' => $this->slug,
            'title' => $this->title,
            'summary' => $this->summary,
            'exercisesCount' => $this->exercises->count(),
            'durationMinutes' => $this->duration_minutes,
            'difficulty' => $this->difficulty,
            'status' => $progress->status($user, $this->resource),
            'completedExercises' => count($progress->solvedExerciseIds($user, $this->resource)),
            'grade' => $progress->grade($user, $this->resource),
            'isMine' => $this->owner_id !== null && $this->owner_id === $user?->id,
            'isPublic' => (bool) $this->is_public,
            'author' => $this->whenLoaded('owner', fn () => $this->owner?->name),
        ];
    }
}
