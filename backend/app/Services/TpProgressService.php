<?php

namespace App\Services;

use App\Models\Tp;
use App\Models\TpAttempt;
use App\Models\TpExercise;
use App\Models\TpHintReveal;
use App\Models\User;
use Illuminate\Support\Collection;

/** Statut d'un TP et de ses exercices pour un étudiant (US-TP-01). */
final class TpProgressService
{
    /** @var array<int, list<int>> cache local : tp_id => ids des exercices réussis */
    private array $solvedCache = [];

    /** @return list<int> */
    public function solvedExerciseIds(User $user, Tp $tp): array
    {
        return $this->solvedCache[$tp->id] ??= TpAttempt::query()
            ->where('user_id', $user->id)
            ->where('is_correct', true)
            ->whereIn('tp_exercise_id', $tp->exercises->pluck('id'))
            ->distinct()
            ->pluck('tp_exercise_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function isLocked(User $user, Tp $tp): bool
    {
        $prerequisite = $tp->prerequisite;
        if ($prerequisite === null) {
            return false;
        }

        return count($this->solvedExerciseIds($user, $prerequisite)) < $prerequisite->exercises->count();
    }

    /** done | in_progress | todo | locked */
    public function status(User $user, Tp $tp): string
    {
        if ($this->isLocked($user, $tp)) {
            return 'locked';
        }
        $solved = count($this->solvedExerciseIds($user, $tp));
        $total = $tp->exercises->count();

        return match (true) {
            $total > 0 && $solved >= $total => 'done',
            $solved > 0 => 'in_progress',
            default => 'todo',
        };
    }

    /** Note sur 20 d'un TP terminé, à partir des points obtenus. */
    public function grade(User $user, Tp $tp): ?string
    {
        if ($this->status($user, $tp) !== 'done') {
            return null;
        }
        $max = (int) $tp->exercises->sum('max_points');
        $earned = (int) TpAttempt::query()
            ->where('user_id', $user->id)
            ->whereIn('tp_exercise_id', $tp->exercises->pluck('id'))
            ->sum('points');

        return $max > 0 ? round($earned / $max * 20).'/20' : null;
    }

    /**
     * Indices déjà révélés, par exercice.
     *
     * @return Collection<array-key, list<int>>
     */
    public function revealedHints(User $user, Tp $tp): Collection
    {
        return TpHintReveal::query()
            ->where('user_id', $user->id)
            ->whereIn('tp_exercise_id', $tp->exercises->pluck('id'))
            ->orderBy('hint_index')
            ->get()
            ->groupBy('tp_exercise_id')
            ->map(fn (Collection $c) => array_values($c->pluck('hint_index')->map(fn ($i) => (int) $i)->all()));
    }

    public function hintsUsed(User $user, TpExercise $exercise): int
    {
        return TpHintReveal::query()->where('user_id', $user->id)->where('tp_exercise_id', $exercise->id)->count();
    }

    /** Points d'un exercice : −25 % par indice, minimum 25 % (docs/06 §4.3). */
    public static function pointsFor(int $maxPoints, int $hintsUsed): int
    {
        $ratio = max(0.25, 1 - 0.25 * $hintsUsed);

        return (int) round($maxPoints * $ratio);
    }
}
