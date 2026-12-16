<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Me\UpdateMeRequest;
use App\Http\Resources\UserResource;
use App\Http\Resources\WorkshopResource;
use App\Models\LessonProgress;
use App\Models\Tp;
use App\Models\User;
use App\Models\Workshop;
use App\Services\ActivityService;
use App\Services\LeaderboardService;
use App\Services\TpProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController extends Controller
{
    public function show(Request $request): UserResource
    {
        return new UserResource($this->user($request)->load('cohort'));
    }

    public function update(UpdateMeRequest $request): UserResource
    {
        $user = $this->user($request);
        $user->update($request->toModelAttributes());

        return new UserResource($user->load('cohort'));
    }

    /** GET /me/dashboard : données de l'accueil (US-HOME-01 à 05). */
    public function dashboard(Request $request, ActivityService $activity, LeaderboardService $leaderboard, TpProgressService $tps): JsonResponse
    {
        $user = $this->user($request);

        // Workshop en cours : celui de la dernière leçon terminée, sinon le premier publié.
        $lastLessonWorkshopId = LessonProgress::query()
            ->where('lesson_progress.user_id', $user->id)
            ->join('lessons', 'lessons.id', '=', 'lesson_progress.lesson_id')
            ->latest('lesson_progress.completed_at')
            ->value('lessons.workshop_id');

        $current = Workshop::query()->catalogFor($user)
            ->withCount(['lessons' => fn ($q) => $q->published()])
            ->withCount(['lessons as completed_lessons_count' => fn ($q) => $q->published()
                ->whereHas('progress', fn ($p) => $p->where('user_id', $user->id))])
            ->when($lastLessonWorkshopId, fn ($q) => $q->orderByRaw('id = ? desc', [$lastLessonWorkshopId]))
            ->orderBy('position')
            ->first();

        $nextLesson = null;
        if ($current) {
            $nextLesson = $current->lessons()->published()
                ->whereDoesntHave('progress', fn ($p) => $p->where('user_id', $user->id))
                ->first(['id', 'position', 'title']);
        }

        $ranking = $leaderboard->ranking($user, 'week');
        $nextTp = Tp::query()->published()->with(['exercises', 'prerequisite.exercises'])->orderBy('position')->get()
            ->first(fn (Tp $tp) => in_array($tps->status($user, $tp), ['in_progress', 'todo'], true));

        return response()->json(['data' => [
            'currentWorkshop' => $current ? (new WorkshopResource($current))->resolve($request) : null,
            'nextLesson' => $nextLesson ? ['id' => $nextLesson->id, 'position' => $nextLesson->position, 'title' => $nextLesson->title] : null,
            'streakDays' => $activity->streakDays($user),
            'lessonsCompleted' => LessonProgress::query()->where('user_id', $user->id)->count(),
            'points' => $activity->totalPoints($user),
            'dailyGoalMinutes' => $user->daily_goal_minutes,
            'timeSpent' => $activity->timeSpentThisMonth($user),
            'leaderboardTop' => array_slice($ranking, 0, 4),
            'myRank' => collect($ranking)->firstWhere('userId', $user->id)['rank'] ?? null,
            'nextTp' => $nextTp ? ['slug' => $nextTp->slug, 'code' => $nextTp->code, 'title' => $nextTp->title,
                'completedExercises' => count($tps->solvedExerciseIds($user, $nextTp)), 'exercisesCount' => $nextTp->exercises->count()] : null,
        ]]);
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
