<?php

namespace App\Http\Controllers\Api\V1\Studio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Studio\LessonRequest;
use App\Http\Resources\Studio\StudioLessonResource;
use App\Models\Lesson;
use App\Models\Workshop;
use App\Services\Studio\PositionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** US-CRE-03 : leçons d'un workshop. */
class LessonController extends Controller
{
    public function __construct(private readonly PositionService $positions) {}

    public function store(LessonRequest $request, Workshop $workshop): JsonResponse
    {
        $this->authorize('update', $workshop);

        $lesson = DB::transaction(function () use ($request, $workshop) {
            $lesson = $workshop->lessons()->create(['position' => $this->positions->next($workshop->lessons()), 'published_at' => now()]
                + $request->toModelAttributes());
            if ($request->has('position')) {
                $this->positions->move($workshop->lessons(), $lesson, $request->integer('position'));
            }

            return $lesson;
        });

        return (new StudioLessonResource($lesson->refresh()))->response()->setStatusCode(201);
    }

    public function update(LessonRequest $request, Lesson $lesson): StudioLessonResource
    {
        $this->authorize('update', $lesson->workshop);
        $lesson->update($request->toModelAttributes());
        if ($request->has('position')) {
            $this->positions->move($lesson->workshop->lessons(), $lesson, $request->integer('position'));
        }

        return new StudioLessonResource($lesson->refresh());
    }

    public function destroy(Lesson $lesson): Response
    {
        $workshop = $lesson->workshop;
        $this->authorize('update', $workshop);
        $lesson->delete();
        $this->positions->compact($workshop->lessons());

        return response()->noContent();
    }
}
