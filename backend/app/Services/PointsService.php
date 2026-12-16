<?php

namespace App\Services;

use App\Models\PointEvent;
use App\Models\User;

/** Écrit dans le journal des points et invalide le classement. */
final class PointsService
{
    public function award(User $user, int $points, string $sourceType, ?int $sourceId = null): void
    {
        if ($points <= 0) {
            return;
        }

        PointEvent::create([
            'user_id' => $user->id,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'points' => $points,
            'occurred_at' => now(),
        ]);

        LeaderboardService::forget($user->cohort_id);
    }
}
