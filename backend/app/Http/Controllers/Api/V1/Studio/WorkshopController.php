<?php

namespace App\Http\Controllers\Api\V1\Studio;

use App\Actions\Studio\ImportWorkshop;
use App\Actions\Studio\SaveWorkshop;
use App\Http\Controllers\Controller;
use App\Http\Requests\Studio\ImportWorkshopRequest;
use App\Http\Requests\Studio\WorkshopRequest;
use App\Http\Resources\Studio\StudioWorkshopResource;
use App\Models\User;
use App\Models\Workshop;
use App\Services\WorkshopMarkdown\WorkshopMarkdownException;
use App\Services\WorkshopMarkdown\WorkshopMarkdownParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/** Mes workshops : création par import Markdown, édition, publication (propriétaire uniquement). */
class WorkshopController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Workshop::class);

        return StudioWorkshopResource::collection(
            Workshop::query()->where('owner_id', $this->user($request)->id)->withCount(['lessons', 'quizQuestions', 'qaCards'])->orderBy('position')->orderBy('id')->get()
        );
    }

    public function store(WorkshopRequest $request, SaveWorkshop $save): JsonResponse
    {
        $this->authorize('create', Workshop::class);
        $workshop = $save->handle(null, $request->toModelAttributes(), $request->has('published') ? $request->boolean('published') : null, $this->user($request));

        return (new StudioWorkshopResource($this->loadContent($workshop)))->response()->setStatusCode(201);
    }

    /** Analyse le fichier sans rien enregistrer : ce qui sera créé, ou les erreurs. */
    public function preview(ImportWorkshopRequest $request, WorkshopMarkdownParser $parser): JsonResponse
    {
        $this->authorize('create', Workshop::class);
        $parsed = $this->parseOrFail(fn () => $parser->parse($request->string('markdown')->toString()));
        $w = $parsed['workshop'];

        return response()->json(['data' => [
            'title' => $w['title'],
            'description' => $w['description'],
            'category' => $w['category'],
            'gradient' => $w['gradient'],
            'illustration' => $w['illustration'],
            'durationMinutes' => $w['duration_minutes'],
            'lessons' => array_map(fn ($l) => ['title' => $l['title'], 'kind' => $l['kind'], 'durationMinutes' => $l['duration_minutes']], $parsed['lessons']),
            'quizQuestions' => array_map(fn ($q) => ['prompt' => $q['prompt'], 'optionsCount' => count($q['options'])], $parsed['quiz']),
            'qaCards' => array_map(fn ($c) => ['shortTitle' => $c['short_title']], $parsed['qa']),
        ]]);
    }

    /** Crée le workshop décrit par le fichier ; il est publié et appartient à l'utilisateur. */
    public function import(ImportWorkshopRequest $request, ImportWorkshop $import): JsonResponse
    {
        $this->authorize('create', Workshop::class);
        $workshop = $this->parseOrFail(fn () => $import->handle($this->user($request), $request->string('markdown')->toString()));

        return (new StudioWorkshopResource($this->loadContent($workshop)))->response()->setStatusCode(201);
    }

    public function show(Workshop $workshop): StudioWorkshopResource
    {
        $this->authorize('update', $workshop);

        return new StudioWorkshopResource($this->loadContent($workshop));
    }

    public function update(WorkshopRequest $request, Workshop $workshop, SaveWorkshop $save): StudioWorkshopResource
    {
        $this->authorize('update', $workshop);
        $save->handle($workshop, $request->toModelAttributes(), $request->has('published') ? $request->boolean('published') : null);

        return new StudioWorkshopResource($this->loadContent($workshop));
    }

    public function destroy(Workshop $workshop): Response
    {
        $this->authorize('delete', $workshop);
        $workshop->delete();

        return response()->noContent();
    }

    /**
     * Les erreurs du fichier deviennent une 422 au format Laravel, sur le champ markdown.
     *
     * @template T
     *
     * @param  callable(): T  $run
     * @return T
     */
    private function parseOrFail(callable $run): mixed
    {
        try {
            return $run();
        } catch (WorkshopMarkdownException $e) {
            throw ValidationException::withMessages(['markdown' => $e->errors]);
        }
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }

    private function loadContent(Workshop $workshop): Workshop
    {
        return $workshop->load(['lessons', 'quizQuestions.options', 'qaCards'])->loadCount(['lessons', 'quizQuestions', 'qaCards']);
    }
}
