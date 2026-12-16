<?php

namespace App\Actions\Quiz;

use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Support\Carbon;

/** Défi du jour : 5 questions tirées du « pool » quotidien, identiques pour tous ce jour-là (US-HOME-02). */
final class DailyChallenge
{
    public const QUESTIONS = 5;

    public const BONUS_POINTS = 25;

    /**
     * 5 questions du jour pour cet utilisateur, tirées de son catalogue
     * (exemples de la plateforme + ses propres cours ; ni l'espace public ni les cours des autres).
     *
     * @return list<int>
     */
    public function questionIdsFor(User $user, Carbon $day): array
    {
        $ids = QuizQuestion::query()->where('is_daily_pool', true)
            ->whereHas('workshop', fn ($q) => $q->catalogFor($user))
            ->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($ids === []) {
            return [];
        }

        mt_srand((int) $day->format('Ymd') + $user->id);
        shuffle($ids);
        mt_srand();

        return array_slice($ids, 0, self::QUESTIONS);
    }

    public function completedToday(User $user): ?QuizAttempt
    {
        $tz = $user->timezone ?: config('app.timezone');

        return QuizAttempt::query()
            ->where('user_id', $user->id)
            ->whereNull('workshop_id')
            ->whereNotNull('finished_at')
            ->where('finished_at', '>=', Carbon::now($tz)->startOfDay()->utc())
            ->latest('finished_at')
            ->first();
    }
}
