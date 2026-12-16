<?php

namespace App\Actions\Tp;

use App\Models\TpAttempt;
use App\Models\TpExercise;
use App\Models\User;
use App\Services\PointsService;
use App\Services\Sandbox\ResultComparator;
use App\Services\Sandbox\SandboxSqlRunner;
use App\Services\TpProgressService;

/**
 * Corrige une requête d'étudiant dans le bac à sable (docs/06-moteur-tp-sql.md §4.3).
 * La solution ne sort jamais du serveur ; seul un extrait de l'écart est renvoyé.
 */
final class GradeTpAttempt
{
    public function __construct(
        private readonly SandboxSqlRunner $runner,
        private readonly ResultComparator $comparator,
        private readonly TpProgressService $progress,
        private readonly PointsService $points,
    ) {}

    /**
     * @return array{isCorrect: bool, rowCount: int, durationMs: int, points: int, diff: array<string, mixed>|null, error: array{code: string, message: string}|null, columns: list<string>, rows: list<list<mixed>>}
     */
    public function handle(User $user, TpExercise $exercise, string $sql): array
    {
        $schema = $exercise->tp->sandboxSchema();
        $actual = $this->runner->run($schema, $sql);
        $hintsUsed = $this->progress->hintsUsed($user, $exercise);

        if ($actual->error !== null) {
            $this->record($user, $exercise, $sql, false, $hintsUsed, 0, $actual->durationMs, $actual->error->message);

            return $this->verdict(false, 0, $actual->durationMs, 0, null, $actual->error->toArray(), [], []);
        }

        $expected = $this->runner->run($schema, $exercise->solution_sql);
        if ($expected->error !== null) {
            report(new \RuntimeException("Solution invalide pour l'exercice {$exercise->id} : {$expected->error->message}"));
            abort(500);
        }

        $diff = $this->comparator->compare($expected, $actual, $exercise->check_mode);
        $isCorrect = $diff === null;

        $alreadySolved = TpAttempt::query()
            ->where('user_id', $user->id)->where('tp_exercise_id', $exercise->id)->where('is_correct', true)->exists();
        // Pas de points pour l’auteur sur son propre TP : il connaît les solutions.
        $ownTp = $exercise->tp->owner_id !== null && $exercise->tp->owner_id === $user->id;
        $points = $isCorrect && ! $alreadySolved && ! $ownTp ? TpProgressService::pointsFor($exercise->max_points, $hintsUsed) : 0;

        $attempt = $this->record($user, $exercise, $sql, $isCorrect, $hintsUsed, $points, $actual->durationMs, null);
        $this->points->award($user, $points, 'tp', $attempt->id);

        return $this->verdict($isCorrect, $actual->rowCount(), $actual->durationMs, $points, $diff, null,
            $actual->columns, array_slice($actual->rows, 0, 200));
    }

    private function record(User $user, TpExercise $exercise, string $sql, bool $ok, int $hints, int $points, int $ms, ?string $error): TpAttempt
    {
        return TpAttempt::create([
            'user_id' => $user->id,
            'tp_exercise_id' => $exercise->id,
            'submitted_sql' => $sql,
            'is_correct' => $ok,
            'hints_used' => $hints,
            'points' => $points,
            'duration_ms' => $ms,
            'error_message' => $error,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $diff
     * @param  array{code: string, message: string}|null  $error
     * @param  list<string>  $columns
     * @param  list<list<mixed>>  $rows
     * @return array{isCorrect: bool, rowCount: int, durationMs: int, points: int, diff: array<string, mixed>|null, error: array{code: string, message: string}|null, columns: list<string>, rows: list<list<mixed>>}
     */
    private function verdict(bool $ok, int $count, int $ms, int $points, ?array $diff, ?array $error, array $columns, array $rows): array
    {
        return [
            'isCorrect' => $ok,
            'rowCount' => $count,
            'durationMs' => $ms,
            'points' => $points,
            'diff' => $diff,
            'error' => $error,
            'columns' => $columns,
            'rows' => $rows,
        ];
    }
}
