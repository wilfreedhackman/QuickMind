<?php

namespace App\Actions\Lessons;

use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use App\Services\LessonProgressService;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** Marque une leçon comme terminée (US-WS-03). Idempotent. */
final class CompleteLesson
{
    public function __construct(private readonly LessonProgressService $progress) {}

    public function handle(User $user, Lesson $lesson, ?int $timeSpentSeconds = null): LessonProgress
    {
        $existing = LessonProgress::query()->where('user_id', $user->id)->where('lesson_id', $lesson->id)->first();
        if ($existing) {
            return $existing;
        }

        if ($this->progress->statusOf($lesson, $user) === 'locked') {
            throw new ConflictHttpException('Termine d’abord la leçon précédente.');
        }

        return LessonProgress::create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'completed_at' => now(),
            // Sans mesure côté client, on retient la durée estimée de la leçon.
            'time_spent_seconds' => $timeSpentSeconds ?? $lesson->duration_minutes * 60,
            'time_kind' => $lesson->timeKind(),
        ]);
    }
}
