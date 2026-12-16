<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Classement de la promo, calculé depuis le journal point_events (US-LB-01).
 * Mis en cache 5 minutes par promo et par période.
 */
final class LeaderboardService
{
    public const PERIODS = ['week', 'month', 'all'];

    /**
     * @return list<array{rank: int, userId: int, name: string, initials: string, points: int}>
     */
    public function ranking(User $viewer, string $period): array
    {
        $cohortId = $viewer->cohort_id;
        $key = 'leaderboard:'.($cohortId ?? 'none').':'.$period;

        /** @var list<array{rank: int, userId: int, name: string, initials: string, points: int}> */
        return Cache::remember($key, now()->addMinutes(5), function () use ($cohortId, $period, $viewer) {
            $since = match ($period) {
                'week' => Carbon::now()->startOfWeek(),
                'month' => Carbon::now()->startOfMonth(),
                default => null,
            };

            $users = User::query()
                ->where('role', 'student')
                ->when($cohortId, fn ($q) => $q->where('cohort_id', $cohortId), fn ($q) => $q->whereKey($viewer->id))
                ->get(['id', 'name']);

            $points = DB::table('point_events')
                ->whereIn('user_id', $users->pluck('id'))
                ->when($since, fn ($q) => $q->where('occurred_at', '>=', $since))
                ->groupBy('user_id')
                ->selectRaw('user_id, SUM(points) as total')
                ->pluck('total', 'user_id');

            $rows = $users->map(fn (User $u) => [
                'userId' => $u->id,
                'name' => $u->name,
                'initials' => $u->initials(),
                'points' => (int) ($points[$u->id] ?? 0),
            ])->sort(fn ($a, $b) => [$b['points'], $a['name']] <=> [$a['points'], $b['name']])->values();

            return $rows->map(fn (array $r, int $i) => ['rank' => $i + 1] + $r)->all();
        });
    }

    public static function forget(?int $cohortId): void
    {
        foreach (self::PERIODS as $period) {
            Cache::forget('leaderboard:'.($cohortId ?? 'none').':'.$period);
        }
    }
}
