<?php

namespace Tests\Feature\Api\V1;

use App\Models\TpAttempt;
use App\Services\Sandbox\SandboxSqlRunner;
use App\Services\Sandbox\SqlError;
use App\Services\Sandbox\SqlResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\Concerns\BuildsContent;
use Tests\TestCase;

/**
 * Le vrai bac à sable PostgreSQL est vérifié par `php artisan tp:check`.
 * Ici, le runner est simulé pour tester les règles (verrous, indices, points, secrets).
 */
class TpTest extends TestCase
{
    use BuildsContent, RefreshDatabase;

    private function fakeRunner(SqlResult $student): void
    {
        $runner = Mockery::mock(SandboxSqlRunner::class);
        $runner->shouldReceive('run')->andReturnUsing(
            fn (string $schema, string $sql) => $sql === 'SELECT nom FROM etudiants'
                ? new SqlResult(['nom'], [['Awa']], 3)
                : $student,
        );
        $this->app->instance(SandboxSqlRunner::class, $runner);
    }

    public function test_list_and_detail_never_expose_solutions(): void
    {
        $user = $this->student();
        $first = $this->tp('selections');
        $this->tp('jointures', $first);

        $this->actingAs($user)->getJson('/api/v1/tps')
            ->assertOk()->assertJsonPath('data.0.status', 'todo')->assertJsonPath('data.1.status', 'locked');

        $detail = $this->actingAs($user)->getJson('/api/v1/tps/selections')
            ->assertOk()
            ->assertJsonPath('data.tables.0.name', 'etudiants')
            ->assertJsonPath('data.tables.0.columns.0.key', 'PK')
            ->assertJsonPath('data.exercises.0.status', 'current')
            ->assertJsonPath('data.exercises.0.hintsCount', 2)
            ->getContent();
        $this->assertStringNotContainsString('solution', $detail);
        $this->assertStringNotContainsString('Utilise SELECT', $detail);

        $this->actingAs($user)->getJson('/api/v1/tps/jointures')->assertForbidden();
    }

    public function test_correct_attempt_awards_points_once_with_hint_penalty(): void
    {
        $user = $this->student();
        $tp = $this->tp('selections');
        $exercise = $tp->exercises->first();
        $this->fakeRunner(new SqlResult(['nom'], [['Awa']], 4));

        $this->actingAs($user)->postJson("/api/v1/tp-exercises/{$exercise->id}/hints")
            ->assertOk()->assertJsonPath('data.text', 'Utilise SELECT.')->assertJsonPath('data.remaining', 1);

        $this->actingAs($user)->postJson("/api/v1/tp-exercises/{$exercise->id}/attempts", ['sql' => 'select nom from etudiants;'])
            ->assertOk()->assertJsonPath('data.isCorrect', true)->assertJsonPath('data.points', 8)->assertJsonPath('data.diff', null);
        $this->actingAs($user)->postJson("/api/v1/tp-exercises/{$exercise->id}/attempts", ['sql' => 'select nom from etudiants;'])
            ->assertOk()->assertJsonPath('data.isCorrect', true)->assertJsonPath('data.points', 0);

        $this->actingAs($user)->getJson('/api/v1/tps/selections')
            ->assertJsonPath('data.exercises.0.status', 'done')
            ->assertJsonPath('data.exercises.0.revealedHints.0', 'Utilise SELECT.')
            ->assertJsonPath('data.status', 'in_progress');
    }

    public function test_wrong_attempt_returns_a_diff_and_sql_errors_are_reported(): void
    {
        $user = $this->student();
        $exercise = $this->tp('selections')->exercises->first();

        $this->fakeRunner(new SqlResult(['id'], [[1]], 2));
        $this->actingAs($user)->postJson("/api/v1/tp-exercises/{$exercise->id}/attempts", ['sql' => 'SELECT id FROM etudiants'])
            ->assertOk()->assertJsonPath('data.isCorrect', false)->assertJsonPath('data.diff.reason', 'columns');

        $this->fakeRunner(SqlResult::failed(new SqlError('read_only', 'Lecture seule.')));
        $this->actingAs($user)->postJson("/api/v1/tp-exercises/{$exercise->id}/attempts", ['sql' => 'DELETE FROM etudiants'])
            ->assertOk()->assertJsonPath('data.error.code', 'read_only');

        $this->assertSame(2, TpAttempt::where('is_correct', false)->count());
    }

    public function test_attempt_validation_and_hint_limit(): void
    {
        $user = $this->student();
        $exercise = $this->tp('selections')->exercises->first();

        $this->actingAs($user)->postJson("/api/v1/tp-exercises/{$exercise->id}/attempts", ['sql' => 'SELECT 1; SELECT 2'])
            ->assertUnprocessable()->assertJsonValidationErrors('sql');

        $this->actingAs($user)->postJson("/api/v1/tp-exercises/{$exercise->id}/hints")->assertOk();
        $this->actingAs($user)->postJson("/api/v1/tp-exercises/{$exercise->id}/hints")->assertOk();
        $this->actingAs($user)->postJson("/api/v1/tp-exercises/{$exercise->id}/hints")->assertStatus(409);
    }

    public function test_exercises_of_a_locked_tp_are_forbidden(): void
    {
        $first = $this->tp('selections');
        $locked = $this->tp('jointures', $first);

        $this->actingAs($this->student())->postJson("/api/v1/tp-exercises/{$locked->exercises->first()->id}/hints")->assertForbidden();
    }
}
