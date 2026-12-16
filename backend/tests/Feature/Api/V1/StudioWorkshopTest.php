<?php

namespace Tests\Feature\Api\V1;

use App\Actions\Quiz\DailyChallenge;
use App\Models\Lesson;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsContent;
use Tests\TestCase;

/** Mes workshops : chaque utilisateur crée (import .md), modifie et partage SES cours. */
class StudioWorkshopTest extends TestCase
{
    use BuildsContent, RefreshDatabase;

    private function example(): string
    {
        return (string) file_get_contents(database_path('seeders/content/docker-conteneurs.md'));
    }

    /** @return array<string, mixed> */
    private function import(User $user): array
    {
        return $this->actingAs($user)->postJson('/api/v1/me/workshops/import', ['markdown' => $this->example()])
            ->assertCreated()->json('data');
    }

    public function test_guests_cannot_use_the_studio(): void
    {
        $this->getJson('/api/v1/me/workshops')->assertUnauthorized();
        $this->postJson('/api/v1/me/workshops/import', ['markdown' => $this->example()])->assertUnauthorized();
    }

    public function test_preview_parses_without_saving(): void
    {
        $this->actingAs($this->student())->postJson('/api/v1/me/workshops/import/preview', ['markdown' => $this->example()])
            ->assertOk()
            ->assertJsonPath('data.title', 'Docker et conteneurs')
            ->assertJsonCount(2, 'data.lessons')
            ->assertJsonCount(3, 'data.quizQuestions')
            ->assertJsonCount(2, 'data.qaCards');
        $this->assertSame(0, Workshop::count());
    }

    public function test_invalid_files_return_line_numbered_errors(): void
    {
        $this->actingAs($this->student())->postJson('/api/v1/me/workshops/import', ['markdown' => "---\ntitre: T\n---\n# Quiz\n## Q ?\n- [ ] A\n- [ ] B\nExplication : x"])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('markdown')
            ->assertJsonFragment(['Ligne 5 : « Q ? » doit avoir exactement une bonne réponse « - [x] », elle en a 0.']);
        $this->assertSame(0, Workshop::count());
    }

    public function test_an_imported_course_is_private_to_its_author(): void
    {
        $author = $this->student();
        $other = $this->student();
        $w = $this->import($author);

        $this->assertTrue($w['published']);
        $this->assertFalse($w['isPublic']);
        $this->assertSame([2, 3, 2], [$w['lessonsCount'], $w['quizQuestionsCount'], $w['qaCardsCount']]);

        // L'auteur le révise depuis son catalogue…
        $this->actingAs($author)->getJson('/api/v1/workshops')->assertJsonPath('data.0.slug', 'docker-et-conteneurs')->assertJsonPath('data.0.isMine', true);
        $this->actingAs($author)->postJson('/api/v1/workshops/docker-et-conteneurs/quiz-attempts')->assertCreated();

        // … les autres ne le voient nulle part.
        $this->actingAs($other)->getJson('/api/v1/workshops')->assertJsonCount(0, 'data');
        $this->actingAs($other)->getJson('/api/v1/workshops/docker-et-conteneurs')->assertNotFound();
        $this->actingAs($other)->getJson('/api/v1/workshops/docker-et-conteneurs/qa-cards')->assertNotFound();
        $this->actingAs($other)->getJson("/api/v1/me/workshops/{$w['id']}")->assertNotFound();
        $this->actingAs($other)->patchJson("/api/v1/me/workshops/{$w['id']}", ['title' => 'Volé'])->assertNotFound();
        $this->actingAs($other)->deleteJson("/api/v1/me/lessons/{$w['lessons'][0]['id']}")->assertNotFound();
        $this->actingAs($other)->getJson('/api/v1/me/workshops')->assertJsonCount(0, 'data');
    }

    public function test_sharing_a_course_in_the_public_space(): void
    {
        $author = User::factory()->create(['name' => 'Inès Roy']);
        $other = $this->student();
        $w = $this->import($author);

        $this->actingAs($other)->getJson('/api/v1/workshops?space=public')->assertJsonCount(0, 'data');

        $this->actingAs($author)->patchJson("/api/v1/me/workshops/{$w['id']}", ['isPublic' => true])->assertOk()->assertJsonPath('data.isPublic', true);

        $this->actingAs($other)->getJson('/api/v1/workshops?space=public')
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.author', 'Inès Roy')->assertJsonPath('data.0.isMine', false)
            ->assertJsonPath('data.0.quizQuestionsCount', 3)->assertJsonPath('data.0.qaCardsCount', 2);
        $this->actingAs($other)->getJson('/api/v1/workshops?space=public&q=dock')->assertJsonCount(1, 'data');
        $this->actingAs($other)->getJson('/api/v1/workshops?space=public&q=kubernetes')->assertJsonCount(0, 'data');
        // Révisable, mais il ne s'ajoute pas à son catalogue ni à son défi du jour.
        $this->actingAs($other)->getJson('/api/v1/workshops/docker-et-conteneurs/lessons')->assertOk()->assertJsonCount(2, 'data');
        $this->actingAs($other)->getJson('/api/v1/workshops')->assertJsonCount(0, 'data');
        $this->assertSame([], app(DailyChallenge::class)->questionIdsFor($other, now()));
        $this->assertCount(3, app(DailyChallenge::class)->questionIdsFor($author, now()));

        // Ni modifiable par les autres, ni visible hors connexion.
        $this->actingAs($other)->patchJson("/api/v1/me/workshops/{$w['id']}", ['isPublic' => false])->assertNotFound();
        auth()->forgetGuards();
        $this->getJson('/api/v1/workshops?space=public')->assertUnauthorized();
    }

    public function test_publication_needs_some_content(): void
    {
        $user = $this->student();
        $w = $this->actingAs($user)->postJson('/api/v1/me/workshops', [
            'title' => 'Vide', 'description' => 'Rien encore.', 'category' => 'algo', 'gradient' => 'pink', 'illustration' => 'cube', 'durationMinutes' => 30,
        ])->assertCreated()->assertJsonPath('data.published', false)->json('data');

        $this->actingAs($user)->patchJson("/api/v1/me/workshops/{$w['id']}", ['published' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('published');

        $this->actingAs($user)->postJson("/api/v1/me/workshops/{$w['id']}/qa-cards", [
            'shortTitle' => 'Pile', 'question' => 'LIFO ou FIFO ?', 'hint' => 'Une pile d’assiettes.', 'answerMd' => 'LIFO.',
        ])->assertCreated();
        $this->actingAs($user)->patchJson("/api/v1/me/workshops/{$w['id']}", ['published' => true])->assertOk()->assertJsonPath('data.published', true);
    }

    public function test_editing_lessons_questions_and_cards(): void
    {
        $user = $this->student();
        $w = $this->import($user);
        [$first, $second] = $w['lessons'];

        $this->actingAs($user)->patchJson("/api/v1/me/lessons/{$second['id']}", ['position' => 1])->assertOk()->assertJsonPath('data.position', 1);
        $this->assertSame(['Volumes et persistance', 'Images et conteneurs'], Lesson::orderBy('position')->pluck('title')->all());
        $this->actingAs($user)->deleteJson("/api/v1/me/lessons/{$first['id']}")->assertNoContent();
        $this->assertSame([1], Lesson::pluck('position')->all());

        $q = $w['quizQuestions'][0];
        $this->actingAs($user)->patchJson("/api/v1/me/quiz-questions/{$q['id']}", ['options' => [
            ['label' => 'A', 'isCorrect' => true], ['label' => 'B', 'isCorrect' => true],
        ]])->assertUnprocessable()->assertJsonValidationErrors('options');
        $this->actingAs($user)->patchJson("/api/v1/me/quiz-questions/{$q['id']}", ['options' => [
            ['id' => $q['options'][0]['id'], 'label' => 'Liste les conteneurs actifs', 'isCorrect' => true], ['label' => 'Autre', 'isCorrect' => false],
        ]])->assertOk()->assertJsonCount(2, 'data.options')->assertJsonPath('data.options.0.id', $q['options'][0]['id']);

        // La bonne réponse ne fuit pas côté révision.
        $attempt = $this->actingAs($user)->postJson('/api/v1/workshops/docker-et-conteneurs/quiz-attempts')->getContent();
        $this->assertStringNotContainsString('isCorrect', (string) $attempt);

        $this->actingAs($user)->patchJson("/api/v1/me/qa-cards/{$w['qaCards'][0]['id']}", ['hint' => 'Classe et objets.'])
            ->assertOk()->assertJsonPath('data.hint', 'Classe et objets.');
        $this->actingAs($user)->deleteJson("/api/v1/me/workshops/{$w['id']}")->assertNoContent();
        $this->assertSame(0, Lesson::count());
    }

    public function test_platform_examples_are_read_only(): void
    {
        $example = $this->workshopWithLessons(1);
        $this->actingAs($this->student())->patchJson("/api/v1/me/workshops/{$example->id}", ['title' => 'X'])->assertNotFound();
        $this->actingAs($this->student())->getJson('/api/v1/workshops')->assertJsonCount(1, 'data')->assertJsonPath('data.0.isMine', false);
    }

    public function test_draft_questions_stay_out_of_the_daily_challenge(): void
    {
        $user = $this->student();
        $draft = Workshop::factory()->draft()->create(['owner_id' => $user->id]);
        $question = $draft->quizQuestions()->create(['prompt' => 'Brouillon ?', 'explanation' => 'E', 'position' => 1, 'is_daily_pool' => true]);
        $question->options()->create(['label' => 'Oui', 'is_correct' => true]);

        $this->assertSame([], app(DailyChallenge::class)->questionIdsFor($user, now()));
    }
}
