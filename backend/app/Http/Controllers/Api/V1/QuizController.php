<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Quiz\AnswerQuizQuestion;
use App\Actions\Quiz\DailyChallenge;
use App\Actions\Quiz\FinishQuizAttempt;
use App\Actions\Quiz\StartQuizAttempt;
use App\Http\Controllers\Controller;
use App\Http\Requests\Quiz\AnswerRequest;
use App\Http\Resources\QuizAttemptResource;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** US-QUIZ et défi du jour (US-HOME-02). */
class QuizController extends Controller
{
    public function start(Request $request, Workshop $workshop, StartQuizAttempt $action): JsonResponse
    {
        abort_unless($workshop->isVisibleTo($request->user()), 404);

        return (new QuizAttemptResource($action->forWorkshop($this->user($request), $workshop)))->response()->setStatusCode(201);
    }

    public function startDaily(Request $request, StartQuizAttempt $action): JsonResponse
    {
        return (new QuizAttemptResource($action->daily($this->user($request))))->response()->setStatusCode(201);
    }

    /** GET /daily-challenge : état du défi du jour. */
    public function daily(Request $request, DailyChallenge $daily): JsonResponse
    {
        $user = $this->user($request);
        $done = $daily->completedToday($user);
        $count = count($daily->questionIdsFor($user, Carbon::now($user->timezone ?: config('app.timezone'))));

        return response()->json(['data' => [
            'available' => $count > 0,
            'questionsCount' => $count,
            'bonusPoints' => DailyChallenge::BONUS_POINTS,
            'completedToday' => $done !== null,
            'score' => $done?->score,
            'maxScore' => $done?->max_score,
        ]]);
    }

    public function answer(AnswerRequest $request, QuizAttempt $attempt, AnswerQuizQuestion $action): JsonResponse
    {
        $this->authorize('update', $attempt);

        return response()->json(['data' => $action->handle($attempt, $request->integer('questionId'), $request->integer('optionId'))]);
    }

    public function finish(Request $request, QuizAttempt $attempt, FinishQuizAttempt $action): JsonResponse
    {
        $this->authorize('update', $attempt);

        return response()->json(['data' => $action->handle($attempt)]);
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
