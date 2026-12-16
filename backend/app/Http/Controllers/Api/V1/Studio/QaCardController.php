<?php

namespace App\Http\Controllers\Api\V1\Studio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Studio\QaCardRequest;
use App\Http\Resources\Studio\StudioQaCardResource;
use App\Models\QaCard;
use App\Models\Workshop;
use App\Services\Studio\PositionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** US-CRE-03 : cartes de la série pas à pas. */
class QaCardController extends Controller
{
    public function __construct(private readonly PositionService $positions) {}

    public function store(QaCardRequest $request, Workshop $workshop): JsonResponse
    {
        $this->authorize('update', $workshop);
        $card = $workshop->qaCards()->create(['position' => $this->positions->next($workshop->qaCards())] + $request->toModelAttributes());
        if ($request->has('position')) {
            $this->positions->move($workshop->qaCards(), $card, $request->integer('position'));
        }

        return (new StudioQaCardResource($card->refresh()))->response()->setStatusCode(201);
    }

    public function update(QaCardRequest $request, QaCard $card): StudioQaCardResource
    {
        $this->authorize('update', $card->workshop);
        $card->update($request->toModelAttributes());
        if ($request->has('position')) {
            $this->positions->move($card->workshop->qaCards(), $card, $request->integer('position'));
        }

        return new StudioQaCardResource($card->refresh());
    }

    public function destroy(QaCard $card): Response
    {
        $workshop = $card->workshop;
        $this->authorize('update', $workshop);
        $card->delete();
        $this->positions->compact($workshop->qaCards());

        return response()->noContent();
    }
}
