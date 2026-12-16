<?php

namespace Tests\Feature\Api\V1;

use App\Models\Cohort;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Comme la SPA : requêtes « stateful » (cookie de session) via Sanctum.
        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
    }

    public function test_register_creates_a_student_in_the_latest_cohort_and_logs_in(): void
    {
        $cohort = Cohort::create(['name' => 'Promo 2026', 'code' => 'P2026']);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Nina Durand', 'email' => 'nina@example.test', 'password' => 'motdepasse1', 'passwordConfirmation' => 'motdepasse1',
        ])->assertCreated()
            ->assertJsonPath('data.email', 'nina@example.test')
            ->assertJsonPath('data.role', 'student')
            ->assertJsonPath('data.cohort', 'Promo 2026')
            ->assertJsonMissingPath('data.password');

        $this->assertAuthenticated();
        $this->assertSame($cohort->id, User::firstWhere('email', 'nina@example.test')->cohort_id);
    }

    public function test_register_validates_input(): void
    {
        $this->postJson('/api/v1/auth/register', ['email' => 'pas-un-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_login_logout_and_me(): void
    {
        $user = User::factory()->create(['email' => 'alex@example.test']);

        $this->getJson('/api/v1/me')->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', ['email' => 'alex@example.test', 'password' => 'mauvais'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/api/v1/auth/login', ['email' => 'alex@example.test', 'password' => 'password'])
            ->assertOk()->assertJsonPath('data.id', $user->id);

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.initials', $user->initials());

        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_forgot_password_never_reveals_if_the_account_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertStatus(202);
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'inconnu@example.test'])->assertStatus(202);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_with_a_valid_token(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token, 'email' => $user->email, 'password' => 'nouveaumdp1', 'passwordConfirmation' => 'nouveaumdp1',
        ])->assertOk();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'nouveaumdp1'])->assertOk();
    }

    public function test_update_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patchJson('/api/v1/me', ['theme' => 'lin', 'dailyGoalMinutes' => 45, 'reminderTime' => '18:30'])
            ->assertOk()
            ->assertJsonPath('data.theme', 'lin')
            ->assertJsonPath('data.dailyGoalMinutes', 45)
            ->assertJsonPath('data.reminderTime', '18:30');

        $this->actingAs($user)->patchJson('/api/v1/me', ['theme' => 'fluo'])->assertUnprocessable()->assertJsonValidationErrors('theme');
    }
}
