<?php

namespace App\Actions\Quiz;

use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Démarre un quiz de workshop ou le défi du jour (US-QUIZ-01). */
final class StartQuizAttempt
{
    public const WORKSHOP_QUESTIONS = 10;

    public function __construct(private readonly DailyChallenge $daily) {}

    public function forWorkshop(User $user, Workshop $workshop): QuizAttempt
    {
        $ids = $workshop->quizQuestions()->pluck('id')->map(fn ($id) => (int) $id)->shuffle()->take(self::WORKSHOP_QUESTIONS)->values()->all();
        if ($ids === []) {
            throw new NotFoundHttpException('Ce workshop n’a pas encore de quiz.');
        }

        return $this->create($user, $workshop->id, $ids);
    }

    public function daily(User $user): QuizAttempt
    {
        if ($this->daily->completedToday($user)) {
            throw new ConflictHttpException('Tu as déjà relevé le défi du jour. Reviens demain !');
        }
        $ids = $this->daily->questionIdsFor($user, Carbon::now($user->timezone ?: config('app.timezone')));
        if ($ids === []) {
            throw new NotFoundHttpException('Pas de défi aujourd’hui.');
        }

        return $this->create($user, null, $ids);
    }

    /** @param  list<int>  $ids */
    private function create(User $user, ?int $workshopId, array $ids): QuizAttempt
    {
        return QuizAttempt::create([
            'user_id' => $user->id,
            'workshop_id' => $workshopId,
            'question_ids' => $ids,
            'started_at' => now(),
            'max_score' => count($ids),
        ]);
    }
}
