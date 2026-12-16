<?php

namespace App\Http\Controllers\Api\V1\Studio;

use App\Actions\Studio\SaveQuizQuestion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Studio\QuizQuestionRequest;
use App\Http\Resources\Studio\StudioQuizQuestionResource;
use App\Models\QuizQuestion;
use App\Models\Workshop;
use App\Services\Studio\PositionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** US-CRE-03 : questions de quiz (QCM à une bonne réponse). */
class QuizQuestionController extends Controller
{
    public function store(QuizQuestionRequest $request, Workshop $workshop, SaveQuizQuestion $save): JsonResponse
    {
        $this->authorize('update', $workshop);

        $question = $save->handle($workshop, null, $request->validated());

        return (new StudioQuizQuestionResource($question))->response()->setStatusCode(201);
    }

    public function update(QuizQuestionRequest $request, QuizQuestion $question, SaveQuizQuestion $save): StudioQuizQuestionResource
    {
        $this->authorize('update', $question->workshop);

        return new StudioQuizQuestionResource($save->handle($question->workshop, $question, $request->validated()));
    }

    public function destroy(QuizQuestion $question, PositionService $positions): Response
    {
        $workshop = $question->workshop;
        $this->authorize('update', $workshop);
        $question->delete();
        $positions->compact($workshop->quizQuestions());

        return response()->noContent();
    }
}
