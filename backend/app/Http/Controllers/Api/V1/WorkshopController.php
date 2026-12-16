<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\WorkshopResource;
use App\Models\Workshop;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WorkshopController extends Controller
{
    /** GET /api/v1/workshops : workshops publiés, dans l'ordre d'affichage. */
    public function index(): AnonymousResourceCollection
    {
        return WorkshopResource::collection(
            Workshop::query()->published()->orderBy('position')->get()
        );
    }

    /** GET /api/v1/workshops/{slug} */
    public function show(Workshop $workshop): WorkshopResource
    {
        abort_unless($workshop->published_at !== null && $workshop->published_at->isPast(), 404);

        return new WorkshopResource($workshop);
    }
}
