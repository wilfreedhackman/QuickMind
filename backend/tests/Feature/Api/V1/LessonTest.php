<?php

namespace Tests\Feature\Api\V1;

use App\Models\Lesson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsContent;
use Tests\TestCase;

class LessonTest extends TestCase
{
    use BuildsContent, RefreshDatabase;

    public function test_lessons_unlock_one_after_another(): void
    {
        $user = $this->student();
        $workshop = $this->workshopWithLessons(3);
        [$first, $second, $third] = Lesson::orderBy('position')->get()->all();

        $this->getJson("/api/v1/workshops/{$workshop->slug}/lessons")->assertUnauthorized();

        $this->actingAs($user)->getJson("/api/v1/workshops/{$workshop->slug}/lessons")
            ->assertOk()
            ->assertJsonPath('data.0.status', 'current')
            ->assertJsonPath('data.1.status', 'locked');

        $this->actingAs($user)->getJson("/api/v1/lessons/{$second->id}")->assertForbidden();
        $this->actingAs($user)->postJson("/api/v1/lessons/{$second->id}/complete")->assertStatus(409);

        $this->actingAs($user)->getJson("/api/v1/lessons/{$first->id}")
            ->assertOk()->assertJsonPath('data.contentMd', '## Leçon 1')->assertJsonPath('data.nextPosition', 2);
        $this->actingAs($user)->postJson("/api/v1/lessons/{$first->id}/complete")->assertOk();
        $this->actingAs($user)->postJson("/api/v1/lessons/{$first->id}/complete")->assertOk(); // idempotent

        $this->actingAs($user)->getJson("/api/v1/workshops/{$workshop->slug}/lessons")
            ->assertJsonPath('data.0.status', 'done')
            ->assertJsonPath('data.1.status', 'current')
            ->assertJsonPath('data.2.status', 'locked');

        $this->actingAs($user)->getJson('/api/v1/workshops')->assertJsonPath('data.0.progress.completedLessons', 1);
        $this->assertSame(1, $third->workshop->lessons()->whereHas('progress')->count());
    }

    public function test_dashboard_summarises_the_student_activity(): void
    {
        $user = $this->student();
        $this->workshopWithLessons(2);
        $this->actingAs($user)->postJson('/api/v1/lessons/'.Lesson::min('id').'/complete');

        $this->actingAs($user)->getJson('/api/v1/me/dashboard')
            ->assertOk()
            ->assertJsonPath('data.lessonsCompleted', 1)
            ->assertJsonPath('data.nextLesson.position', 2)
            ->assertJsonStructure(['data' => ['currentWorkshop', 'streakDays', 'points', 'dailyGoalMinutes', 'timeSpent', 'leaderboardTop', 'myRank', 'nextTp']]);
    }
}
