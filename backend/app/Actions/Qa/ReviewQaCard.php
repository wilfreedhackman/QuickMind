<?php

namespace App\Actions\Qa;

use App\Enums\QaVerdict;
use App\Models\QaCard;
use App\Models\QaReview;
use App\Models\User;

/** Auto-évaluation d'une carte : « à revoir » la repropose le lendemain (US-QA-03, US-QA-04). */
final class ReviewQaCard
{
    public function handle(User $user, QaCard $card, QaVerdict $verdict): QaReview
    {
        return QaReview::create([
            'user_id' => $user->id,
            'qa_card_id' => $card->id,
            'verdict' => $verdict,
            'reviewed_at' => now(),
            'next_review_on' => $verdict === QaVerdict::Review ? now($user->timezone ?: config('app.timezone'))->addDay()->toDateString() : null,
        ]);
    }
}
