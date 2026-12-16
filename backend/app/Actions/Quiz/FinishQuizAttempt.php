<?php

namespace App\Actions\Quiz;

use App\Models\QuizAttempt;
use App\Services\PointsService;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** Termine un quiz : score, précision, temps et points (US-QUIZ-03). */
final class FinishQuizAttempt
{
    public const POINTS_PER_CORRECT = 3;

    public function __construct(private readonly PointsService $points) {}

    /** @return array{score: int, maxScore: int, accuracy: float, durationSeconds: int, pointsEarned: int} */
    public function handle(QuizAttempt $attempt): array
    {
        if ($attempt->finished_at !== null) {
            throw new ConflictHttpException('Ce quiz est déjà terminé.');
        }

        $score = $attempt->answers()->where('is_correct', true)->count();
        $attempt->update(['finished_at' => now(), 'score' => $score]);

        $earned = $score * self::POINTS_PER_CORRECT;
        if ($attempt->isDaily()) {
            $earned += DailyChallenge::BONUS_POINTS;
        }
        $this->points->award($attempt->user, $earned, $attempt->isDaily() ? 'daily' : 'quiz', $attempt->id);

        return [
            'score' => $score,
            'maxScore' => $attempt->max_score,
            'accuracy' => $attempt->max_score > 0 ? round($score / $attempt->max_score, 2) : 0.0,
            'durationSeconds' => (int) $attempt->started_at->diffInSeconds($attempt->finished_at, true),
            'pointsEarned' => $earned,
        ];
    }
}
