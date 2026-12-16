<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LeaderboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** US-LB : classement de la promo. */
class LeaderboardController extends Controller
{
    public function index(Request $request, LeaderboardService $leaderboard): JsonResponse
    {
        $request->validate(['period' => ['sometimes', 'in:week,month,all']]);
        /** @var User $user */
        $user = $request->user();

        $rows = collect($leaderboard->ranking($user, (string) $request->query('period', 'week')))
            ->map(fn (array $r) => $r + ['isMe' => $r['userId'] === $user->id]);
        $me = $rows->firstWhere('isMe', true);
        $above = $me && $me['rank'] > 1 ? $rows->firstWhere('rank', $me['rank'] - 1) : null;

        return response()->json([
            'data' => $rows->values(),
            'meta' => [
                'me' => $me,
                'pointsToNextRank' => $above ? max(1, $above['points'] - $me['points'] + 1) : null,
                'cohort' => $user->cohort?->name,
            ],
        ]);
    }
}
