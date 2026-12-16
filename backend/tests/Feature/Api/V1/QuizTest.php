<?php

namespace Tests\Feature\Api\V1;

use App\Models\PointEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsContent;
use Tests\TestCase;

class QuizTest extends TestCase
{
    use BuildsContent, RefreshDatabase;

    public function test_full_quiz_attempt_is_corrected_on_the_server(): void
    {
        $user = $this->student();
        $workshop = $this->workshopWithLessons(1);
        $this->quizQuestions($workshop, 3);

        $attempt = $this->actingAs($user)->postJson("/api/v1/workshops/{$workshop->slug}/quiz-attempts")
            ->assertCreated()
            ->assertJsonCount(3, 'data.questions')
            ->assertJsonPath('data.timeLimitSeconds', 90)
            ->json('data');
        $this->assertStringNotContainsString('isCorrect', json_encode($attempt));
        $this->assertStringNotContainsString('is_correct', json_encode($attempt));

        [$q1, $q2, $q3] = $attempt['questions'];
        $wrong = collect($q2['options'])->firstWhere('label', 'Fausse')['id'];

        $this->actingAs($user)->postJson("/api/v1/quiz-attempts/{$attempt['id']}/answers", ['questionId' => $q1['id'], 'optionId' => $this->correctOptionId($q1['id'])])
            ->assertOk()->assertJsonPath('data.isCorrect', true);
        $this->actingAs($user)->postJson("/api/v1/quiz-attempts/{$attempt['id']}/answers", ['questionId' => $q1['id'], 'optionId' => $this->correctOptionId($q1['id'])])
            ->assertStatus(409);
        $this->actingAs($user)->postJson("/api/v1/quiz-attempts/{$attempt['id']}/answers", ['questionId' => $q2['id'], 'optionId' => $wrong])
            ->assertOk()->assertJsonPath('data.isCorrect', false)->assertJsonPath('data.correctOptionId', $this->correctOptionId($q2['id']));
        $this->actingAs($user)->postJson("/api/v1/quiz-attempts/{$attempt['id']}/answers", ['questionId' => $q3['id'], 'optionId' => $this->correctOptionId($q3['id'])]);

        $this->actingAs($user)->postJson("/api/v1/quiz-attempts/{$attempt['id']}/finish")
            ->assertOk()
            ->assertJsonPath('data.score', 2)
            ->assertJsonPath('data.maxScore', 3)
            ->assertJsonPath('data.pointsEarned', 6);
        $this->assertSame(6, (int) PointEvent::where('user_id', $user->id)->sum('points'));

        $this->actingAs($user)->postJson("/api/v1/quiz-attempts/{$attempt['id']}/answers", ['questionId' => $q3['id'], 'optionId' => 1])->assertStatus(409);
    }

    public function test_an_attempt_belongs_to_its_owner(): void
    {
        $workshop = $this->workshopWithLessons(1);
        $this->quizQuestions($workshop, 1);
        $id = $this->actingAs($this->student())->postJson("/api/v1/workshops/{$workshop->slug}/quiz-attempts")->json('data.id');

        $this->actingAs($this->student())->postJson("/api/v1/quiz-attempts/{$id}/finish")->assertForbidden();
    }

    public function test_daily_challenge_can_be_played_once_a_day(): void
    {
        $user = $this->student();
        $workshop = $this->workshopWithLessons(1);
        $this->quizQuestions($workshop, 6, daily: true);

        $this->actingAs($user)->getJson('/api/v1/daily-challenge')
            ->assertOk()->assertJsonPath('data.available', true)->assertJsonPath('data.questionsCount', 5)->assertJsonPath('data.completedToday', false);

        $attempt = $this->actingAs($user)->postJson('/api/v1/daily-challenge/attempts')->assertCreated()->assertJsonPath('data.isDaily', true)->json('data');
        foreach ($attempt['questions'] as $q) {
            $this->actingAs($user)->postJson("/api/v1/quiz-attempts/{$attempt['id']}/answers", ['questionId' => $q['id'], 'optionId' => $this->correctOptionId($q['id'])]);
        }
        $this->actingAs($user)->postJson("/api/v1/quiz-attempts/{$attempt['id']}/finish")
            ->assertOk()->assertJsonPath('data.score', 5)->assertJsonPath('data.pointsEarned', 15 + 25);

        $this->actingAs($user)->getJson('/api/v1/daily-challenge')->assertJsonPath('data.completedToday', true)->assertJsonPath('data.score', 5);
        $this->actingAs($user)->postJson('/api/v1/daily-challenge/attempts')->assertStatus(409);
    }
}
