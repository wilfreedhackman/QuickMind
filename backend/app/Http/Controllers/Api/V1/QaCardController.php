<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Qa\ReviewQaCard;
use App\Enums\QaVerdict;
use App\Http\Controllers\Controller;
use App\Http\Requests\Qa\ReviewRequest;
use App\Http\Resources\QaCardResource;
use App\Models\QaCard;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** US-QA : questions-réponses pas à pas. */
class QaCardController extends Controller
{
    public function index(Request $request, Workshop $workshop): AnonymousResourceCollection
    {
        abort_unless($workshop->isVisibleTo($request->user()), 404);
        /** @var User $user */
        $user = $request->user();

        return QaCardResource::collection(
            $workshop->qaCards()
                ->with(['reviews' => fn ($q) => $q->where('user_id', $user->id)->latest('reviewed_at')->latest('id')])
                ->get()
        );
    }

    public function review(ReviewRequest $request, QaCard $card, ReviewQaCard $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $review = $action->handle($user, $card, QaVerdict::from($request->validated('verdict')));

        return response()->json(['data' => [
            'verdict' => $review->verdict->value,
            'nextReviewOn' => $review->next_review_on?->toDateString(),
        ]], 201);
    }
}
