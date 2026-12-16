<?php

namespace App\Services;

use App\Models\LessonProgress;
use App\Models\PointEvent;
use App\Models\QaReview;
use App\Models\QuizAttempt;
use App\Models\TpAttempt;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Série de jours d'activité et temps de révision (US-HOME-03, US-HOME-04).
 * Un jour compte si l'étudiant a terminé une leçon, un quiz, une carte pas à pas
 * ou un exercice de TP, dans son fuseau horaire.
 */
final class ActivityService
{
    public function streakDays(User $user): int
    {
        $tz = $user->timezone ?: config('app.timezone');
        $days = $this->activeDays($user, $tz);
        if ($days === []) {
            return 0;
        }

        $cursor = Carbon::now($tz)->startOfDay();
        // La série reste valable si l'étudiant n'a pas encore travaillé aujourd'hui.
        if (! isset($days[$cursor->toDateString()])) {
            $cursor->subDay();
        }

        $streak = 0;
        while (isset($days[$cursor->toDateString()])) {
            $streak++;
            $cursor->subDay();
        }

        return $streak;
    }

    public function totalPoints(User $user): int
    {
        return (int) PointEvent::query()->where('user_id', $user->id)->sum('points');
    }

    /**
     * Minutes de théorie et de pratique pour chaque jour du mois courant.
     *
     * @return list<array{date: string, theoryMinutes: int, practiceMinutes: int}>
     */
    public function timeSpentThisMonth(User $user): array
    {
        $tz = $user->timezone ?: config('app.timezone');
        $start = Carbon::now($tz)->startOfMonth();
        $end = Carbon::now($tz)->endOfMonth();

        $byDay = [];
        LessonProgress::query()
            ->where('user_id', $user->id)
            ->whereBetween('completed_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->get(['completed_at', 'time_spent_seconds', 'time_kind'])
            ->each(function (LessonProgress $p) use (&$byDay, $tz) {
                $day = $p->completed_at->copy()->setTimezone($tz)->toDateString();
                $key = $p->time_kind === 'pratique' ? 'practiceMinutes' : 'theoryMinutes';
                $byDay[$day][$key] = ($byDay[$day][$key] ?? 0) + intdiv($p->time_spent_seconds, 60);
            });

        $out = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $date = $d->toDateString();
            $out[] = [
                'date' => $date,
                'theoryMinutes' => $byDay[$date]['theoryMinutes'] ?? 0,
                'practiceMinutes' => $byDay[$date]['practiceMinutes'] ?? 0,
            ];
        }

        return $out;
    }

    /** @return array<string, true> jours actifs (Y-m-d) sur les 400 derniers jours */
    private function activeDays(User $user, string $tz): array
    {
        $since = Carbon::now()->subDays(400);
        $timestamps = collect()
            ->merge(LessonProgress::query()->where('user_id', $user->id)->where('completed_at', '>=', $since)->pluck('completed_at'))
            ->merge(QuizAttempt::query()->where('user_id', $user->id)->whereNotNull('finished_at')->where('finished_at', '>=', $since)->pluck('finished_at'))
            ->merge(QaReview::query()->where('user_id', $user->id)->where('reviewed_at', '>=', $since)->pluck('reviewed_at'))
            ->merge(TpAttempt::query()->where('user_id', $user->id)->where('is_correct', true)->where('created_at', '>=', $since)->pluck('created_at'));

        $days = [];
        foreach ($timestamps as $ts) {
            $days[Carbon::parse($ts)->setTimezone($tz)->toDateString()] = true;
        }

        return $days;
    }
}
