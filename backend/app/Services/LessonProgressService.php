<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Support\Collection;

/** Statut des leçons d'un workshop pour un étudiant (US-WS-02). */
final class LessonProgressService
{
    /**
     * Leçons publiées du workshop avec leur statut : done | current | locked.
     * Une leçon est verrouillée tant que la précédente n'est pas terminée.
     *
     * @return Collection<int, array{lesson: Lesson, status: string}>
     */
    public function lessonsWithStatus(Workshop $workshop, ?User $user): Collection
    {
        $lessons = $workshop->lessons()->published()->get();
        $done = $user ? $this->completedLessonIds($user, $lessons->pluck('id')->all()) : [];

        $previousDone = true;

        return $lessons->map(function (Lesson $lesson) use ($done, &$previousDone) {
            $isDone = in_array($lesson->id, $done, true);
            $status = $isDone ? 'done' : ($previousDone ? 'current' : 'locked');
            $previousDone = $isDone;

            return ['lesson' => $lesson, 'status' => $status];
        })->values();
    }

    public function statusOf(Lesson $lesson, User $user): string
    {
        return $this->lessonsWithStatus($lesson->workshop, $user)
            ->firstWhere(fn (array $item) => $item['lesson']->id === $lesson->id)['status'] ?? 'locked';
    }

    /**
     * @param  list<int>  $lessonIds
     * @return list<int>
     */
    private function completedLessonIds(User $user, array $lessonIds): array
    {
        return LessonProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('lesson_id', $lessonIds)
            ->pluck('lesson_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
