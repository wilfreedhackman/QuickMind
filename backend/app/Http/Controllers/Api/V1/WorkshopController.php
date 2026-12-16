<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\WorkshopResource;
use App\Models\User;
use App\Models\Workshop;
use App\Services\LessonProgressService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

class WorkshopController extends Controller
{
    /**
     * GET /api/v1/workshops : le catalogue (exemples de la plateforme + mes cours).
     * ?space=public : l'espace public, les cours partagés par les utilisateurs (connexion requise).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'category' => ['sometimes', 'in:donnees,algo,reseaux,ia,securite'],
            'space' => ['sometimes', 'in:catalog,public'],
            'q' => ['sometimes', 'string', 'max:80'],
        ]);
        $user = $this->viewer();
        $public = $request->query('space') === 'public';
        abort_if($public && $user === null, 401, 'Connecte-toi pour voir l’espace public.');

        return WorkshopResource::collection(
            $this->withCounts(Workshop::query(), $user)
                ->when($public, fn ($q) => $q->inPublicSpace()->with('owner:id,name')->latest('published_at'),
                    fn ($q) => $q->catalogFor($user)->orderByRaw('owner_id is null')->orderBy('position')->orderBy('id'))
                ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
                ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                    ->whereLike('title', '%'.addcslashes((string) $term, '%_\\').'%')
                    ->orWhereLike('description', '%'.addcslashes((string) $term, '%_\\').'%')))
                ->get()
        );
    }

    /** GET /api/v1/workshops/{slug} : un cours de mon catalogue ou de l'espace public. */
    public function show(string $slug): WorkshopResource
    {
        $user = $this->viewer();

        return new WorkshopResource(
            $this->withCounts(Workshop::query(), $user)->visibleTo($user)->with('owner:id,name')->where('slug', $slug)->firstOrFail()
        );
    }

    /** GET /api/v1/workshops/{slug}/lessons : leçons + statut (US-WS-02). */
    public function lessons(Request $request, Workshop $workshop, LessonProgressService $progress): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($workshop->isVisibleTo($user), 404);

        return response()->json([
            'data' => $progress->lessonsWithStatus($workshop, $user)->map(fn (array $item) => [
                'id' => $item['lesson']->id,
                'position' => $item['lesson']->position,
                'title' => $item['lesson']->title,
                'kind' => $item['lesson']->kind,
                'durationMinutes' => $item['lesson']->duration_minutes,
                'status' => $item['status'],
            ]),
        ]);
    }

    /** Route publique : on lit la session sans l'exiger. */
    private function viewer(): ?User
    {
        $user = Auth::guard('sanctum')->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * Nombre de leçons, et la progression si une session existe.
     *
     * @param  Builder<Workshop>  $query
     * @return Builder<Workshop>
     */
    private function withCounts(Builder $query, ?User $user): Builder
    {
        return $query
            ->withCount(['lessons' => fn ($q) => $q->published(), 'quizQuestions', 'qaCards'])
            ->when($user, fn ($q) => $q->withCount(['lessons as completed_lessons_count' => fn ($l) => $l->published()
                ->whereHas('progress', fn ($p) => $p->where('user_id', $user->getAuthIdentifier()))]));
    }
}
