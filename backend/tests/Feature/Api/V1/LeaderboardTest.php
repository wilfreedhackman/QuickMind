<?php

namespace Tests\Feature\Api\V1;

use App\Models\PointEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsContent;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use BuildsContent, RefreshDatabase;

    public function test_ranking_is_per_cohort_and_marks_the_current_student(): void
    {
        $me = $this->student();
        $rival = $this->student();
        PointEvent::create(['user_id' => $me->id, 'points' => 10, 'source_type' => 'quiz', 'occurred_at' => now()]);
        PointEvent::create(['user_id' => $rival->id, 'points' => 30, 'source_type' => 'quiz', 'occurred_at' => now()]);
        PointEvent::create(['user_id' => $rival->id, 'points' => 500, 'source_type' => 'quiz', 'occurred_at' => now()->subYear()]);

        $this->actingAs($me)->getJson('/api/v1/leaderboard?period=week')
            ->assertOk()
            ->assertJsonPath('data.0.userId', $rival->id)
            ->assertJsonPath('data.0.points', 30)
            ->assertJsonPath('data.1.isMe', true)
            ->assertJsonPath('meta.me.rank', 2)
            ->assertJsonPath('meta.pointsToNextRank', 21)
            ->assertJsonPath('meta.cohort', 'Promo test');

        $this->actingAs($me)->getJson('/api/v1/leaderboard?period=all')->assertJsonPath('data.0.points', 530);
        $this->actingAs($me)->getJson('/api/v1/leaderboard?period=year')->assertUnprocessable();
    }
}
