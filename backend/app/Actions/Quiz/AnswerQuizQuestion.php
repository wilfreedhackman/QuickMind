<?php

namespace App\Actions\Quiz;

use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** Corrige une réponse côté serveur (US-QUIZ-02). */
final class AnswerQuizQuestion
{
    /** @return array{isCorrect: bool, correctOptionId: int, explanation: string} */
    public function handle(QuizAttempt $attempt, int $questionId, int $optionId): array
    {
        if ($attempt->finished_at !== null) {
            throw new ConflictHttpException('Ce quiz est terminé.');
        }
        if (! in_array($questionId, $attempt->question_ids, true)) {
            throw ValidationException::withMessages(['questionId' => ['Cette question ne fait pas partie du quiz.']]);
        }
        if ($attempt->answers()->where('quiz_question_id', $questionId)->exists()) {
            throw new ConflictHttpException('Question déjà répondue.');
        }

        $question = QuizQuestion::with('options')->findOrFail($questionId);
        $option = $question->options->firstWhere('id', $optionId);
        if (! $option instanceof QuizOption) {
            throw ValidationException::withMessages(['optionId' => ['Proposition inconnue.']]);
        }
        /** @var QuizOption $correct */
        $correct = $question->options->firstWhere('is_correct', true);

        QuizAnswer::create([
            'quiz_attempt_id' => $attempt->id,
            'quiz_question_id' => $question->id,
            'quiz_option_id' => $option->id,
            'is_correct' => $option->is_correct,
            'answered_at' => now(),
        ]);

        return [
            'isCorrect' => $option->is_correct,
            'correctOptionId' => $correct->id,
            'explanation' => $question->explanation,
        ];
    }
}
