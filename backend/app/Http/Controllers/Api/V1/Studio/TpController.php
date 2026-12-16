<?php

namespace App\Http\Controllers\Api\V1\Studio;

use App\Actions\Studio\ImportTp;
use App\Http\Controllers\Controller;
use App\Http\Requests\Studio\ImportWorkshopRequest;
use App\Http\Requests\Studio\TpRequest;
use App\Http\Resources\Studio\StudioTpResource;
use App\Models\Tp;
use App\Models\User;
use App\Services\Sandbox\SandboxUnavailableException;
use App\Services\WorkshopMarkdown\WorkshopMarkdownException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/** Mes TP SQL : import d'un fichier .md (docs/12), partage, suppression. Droits : TpPolicy. */
class TpController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $tps = Tp::query()->where('owner_id', $this->user($request)->id)
            ->withCount('exercises')->orderByDesc('id')->get();

        return StudioTpResource::collection($tps);
    }

    /** Analyse le fichier et vérifie schéma, données et solutions dans le bac à sable, sans rien garder. */
    public function preview(ImportWorkshopRequest $request, ImportTp $import): JsonResponse
    {
        return response()->json(['data' => $this->orFail(fn () => $import->preview($request->string('markdown')->toString()))]);
    }

    public function import(ImportWorkshopRequest $request, ImportTp $import): JsonResponse
    {
        $tp = $this->orFail(fn () => $import->handle($this->user($request), $request->string('markdown')->toString()));

        return (new StudioTpResource($tp->loadCount('exercises')))->response()->setStatusCode(201);
    }

    public function update(TpRequest $request, Tp $tp): StudioTpResource
    {
        $this->authorize('update', $tp);
        $tp->update(['is_public' => $request->boolean('isPublic')]);

        return new StudioTpResource($tp->loadCount('exercises'));
    }

    public function destroy(Tp $tp, ImportTp $import): Response
    {
        $this->authorize('delete', $tp);
        $tp->delete();
        $import->forget($tp);

        return response()->noContent();
    }

    /**
     * Erreurs du fichier → 422 sur « markdown » ; bac à sable injoignable → 503.
     *
     * @template T
     *
     * @param  callable(): T  $run
     * @return T
     */
    private function orFail(callable $run): mixed
    {
        try {
            return $run();
        } catch (WorkshopMarkdownException $e) {
            throw ValidationException::withMessages(['markdown' => $e->errors]);
        } catch (SandboxUnavailableException $e) {
            report($e);
            abort(503, 'Le bac à sable SQL est indisponible : réessaie dans un instant.');
        }
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
