<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Tp\GradeTpAttempt;
use App\Actions\Tp\RevealTpHint;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tp\AttemptRequest;
use App\Http\Resources\TpDetailResource;
use App\Http\Resources\TpSummaryResource;
use App\Models\Tp;
use App\Models\TpExercise;
use App\Models\User;
use App\Services\TpProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** US-TP : TP SQL (docs/06-moteur-tp-sql.md). */
class TpController extends Controller
{
    public function index(Request $request, TpProgressService $progress): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['sometimes', 'in:todo,done'],
            'space' => ['sometimes', 'in:catalog,public'],
            'q' => ['sometimes', 'nullable', 'string', 'max:80'],
        ]);
        /** @var User $user */
        $user = $request->user();

        $query = Tp::query()->with(['exercises', 'prerequisite.exercises', 'owner:id,name']);
        if ($request->query('space') === 'public') {
            // Espace public : TP partagés par leurs auteurs, du plus récent au plus ancien.
            $query->inPublicSpace()->latest('published_at');
            if (is_string($q = $request->query('q')) && trim($q) !== '') {
                $like = '%'.addcslashes(trim($q), '%_\\').'%';
                $query->where(fn ($w) => $w->whereLike('title', $like)->orWhereLike('summary', $like));
            }
        } else {
            // Liste « TP SQL » : ceux de la plateforme (dans l'ordre), puis les miens.
            $query->catalogFor($user)->orderByRaw('owner_id is not null')->orderBy('position')->orderBy('id');
        }
        $tps = $query->get();
        if ($request->query('status') === 'done') {
            $tps = $tps->filter(fn (Tp $tp) => $progress->status($user, $tp) === 'done');
        } elseif ($request->query('status') === 'todo') {
            $tps = $tps->filter(fn (Tp $tp) => $progress->status($user, $tp) !== 'done');
        }

        return TpSummaryResource::collection($tps->values());
    }

    public function show(Request $request, Tp $tp): TpDetailResource
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($tp->isVisibleTo($user), 404);
        $tp->load(['exercises', 'prerequisite.exercises', 'owner:id,name']);
        $this->authorize('view', $tp);

        return new TpDetailResource($tp);
    }

    public function hint(Request $request, TpExercise $exercise, RevealTpHint $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeExercise($user, $exercise);

        return response()->json(['data' => $action->handle($user, $exercise)]);
    }

    public function attempt(AttemptRequest $request, TpExercise $exercise, GradeTpAttempt $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeExercise($user, $exercise);

        return response()->json(['data' => $action->handle($user, $exercise, $request->validated('sql'))]);
    }

    private function authorizeExercise(User $user, TpExercise $exercise): void
    {
        $tp = $exercise->tp->load(['exercises', 'prerequisite.exercises']);
        abort_unless($tp->isVisibleTo($user), 404);
        $this->authorize('view', $tp);
    }
}
