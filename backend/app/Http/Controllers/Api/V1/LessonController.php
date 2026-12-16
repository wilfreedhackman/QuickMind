<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Lessons\CompleteLesson;
use App\Http\Controllers\Controller;
use App\Http\Resources\LessonResource;
use App\Models\Lesson;
use App\Models\User;
use App\Services\LessonProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    /** GET /lessons/{id} : contenu Markdown d'une leçon (US-WS-03). */
    public function show(Request $request, Lesson $lesson, LessonProgressService $progress): LessonResource
    {
        $this->ensureVisible($lesson, $request->user());
        $this->authorize('view', $lesson);
        /** @var User $user */
        $user = $request->user();

        $next = $lesson->workshop->lessons()->published()->where('position', '>', $lesson->position)->value('position');

        return new LessonResource($lesson, $progress->statusOf($lesson, $user), $next !== null ? (int) $next : null);
    }

    /** POST /lessons/{id}/complete */
    public function complete(Request $request, Lesson $lesson, CompleteLesson $action, LessonProgressService $progress): JsonResponse
    {
        $this->ensureVisible($lesson, $request->user());
        /** @var User $user */
        $user = $request->user();
        $request->validate(['timeSpentSeconds' => ['sometimes', 'integer', 'min:0', 'max:36000']]);

        $action->handle($user, $lesson, $request->integer('timeSpentSeconds') ?: null);

        $items = $progress->lessonsWithStatus($lesson->workshop, $user);

        return response()->json(['data' => [
            'lessonId' => $lesson->id,
            'completedLessons' => $items->where('status', 'done')->count(),
            'lessonsCount' => $items->count(),
        ]]);
    }

    private function ensureVisible(Lesson $lesson, ?User $user): void
    {
        abort_unless($lesson->published_at !== null && $lesson->published_at->isPast() && $lesson->workshop->isVisibleTo($user), 404);
    }
}
