<?php

namespace Tests\Feature\Api\V1;

use App\Models\Tp;
use App\Models\User;
use App\Services\Sandbox\SandboxLoadException;
use App\Services\Sandbox\SandboxSqlRunner;
use App\Services\Sandbox\SandboxTpLoader;
use App\Services\Sandbox\SandboxUnavailableException;
use App\Services\Sandbox\SqlError;
use App\Services\Sandbox\SqlResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Mockery\MockInterface;
use Tests\Concerns\BuildsContent;
use Tests\TestCase;

/**
 * Mes TP SQL : import d'un fichier .md, TP privé, partage, droits, points.
 * Le bac à sable est simulé ici (SQLite) : le chargement réel et l'isolation par rôle sont
 * vérifiés sur PostgreSQL (docs/06 §6).
 */
class StudioTpTest extends TestCase
{
    use BuildsContent, RefreshDatabase;

    private MockInterface $loader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->loader = Mockery::mock(SandboxTpLoader::class);
        $this->loader->shouldReceive('drop')->byDefault();
        $this->app->instance(SandboxTpLoader::class, $this->loader);

        $runner = Mockery::mock(SandboxSqlRunner::class);
        $runner->shouldReceive('run')->andReturnUsing(fn (string $schema, string $sql) => str_contains($sql, 'inconnue')
            ? SqlResult::failed(new SqlError(SqlError::SYNTAX, 'column "inconnue" does not exist'))
            : new SqlResult(['titre'], [['Emma']], 2));
        $this->app->instance(SandboxSqlRunner::class, $runner);
    }

    private function example(): string
    {
        return (string) file_get_contents(database_path('seeders/content/tp-bibliotheque.md'));
    }

    /** @return array<string, mixed> */
    private function import(User $user): array
    {
        $this->loader->shouldReceive('load')->once();

        return $this->actingAs($user)->postJson('/api/v1/me/tps/import', ['markdown' => $this->example()])
            ->assertCreated()->json('data');
    }

    public function test_preview_checks_the_sql_in_a_throwaway_schema(): void
    {
        $this->loader->shouldReceive('load')->once()->withArgs(fn (string $schema) => str_starts_with($schema, 'tp_check_'));
        $this->loader->shouldReceive('drop')->once()->withArgs(fn (string $schema) => str_starts_with($schema, 'tp_check_'));

        $this->actingAs($this->student())->postJson('/api/v1/me/tps/import/preview', ['markdown' => $this->example()])
            ->assertOk()
            ->assertJsonPath('data.title', 'Bibliothèque municipale')
            ->assertJsonPath('data.tables.1.name', 'livres')
            ->assertJsonCount(3, 'data.exercises');
        $this->assertSame(0, Tp::count());
    }

    public function test_sql_errors_point_to_the_line_of_the_file(): void
    {
        $this->loader->shouldReceive('load')->once()->andThrow(new SandboxLoadException('seed', 'relation "livre" does not exist', 2));
        $this->actingAs($this->student())->postJson('/api/v1/me/tps/import', ['markdown' => $this->example()])
            ->assertUnprocessable()
            ->assertJsonPath('errors.markdown.0', 'Ligne 38 (Données) : relation "livre" does not exist');
        $this->loader->shouldReceive('load')->once();

        $broken = str_replace('WHERE annee < 1850', 'WHERE inconnue < 1850', $this->example());
        $this->actingAs($this->student())->postJson('/api/v1/me/tps/import/preview', ['markdown' => $broken])
            ->assertUnprocessable()
            ->assertJsonPath('errors.markdown.0', 'Ligne 63 : la solution de « Livres anciens » échoue : column "inconnue" does not exist');
        $this->assertSame(0, Tp::count());
    }

    public function test_an_imported_tp_is_private_then_shared_by_its_author(): void
    {
        $author = User::factory()->create(['name' => 'Inès Roy']);
        $other = $this->student();
        $platform = $this->tp('selections');
        $created = $this->import($author);
        $tp = Tp::findOrFail($created['id']);
        $this->assertSame("tp_u{$tp->id}", $tp->sandboxSchema());

        $this->actingAs($author)->getJson('/api/v1/tps')->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.isMine', true)->assertJsonPath('data.1.status', 'todo');
        $this->actingAs($author)->getJson('/api/v1/me/tps')->assertJsonCount(1, 'data')->assertJsonPath('data.0.exercisesCount', 3);

        // Privé : introuvable pour les autres.
        $this->actingAs($other)->getJson('/api/v1/tps')->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', $platform->slug);
        $this->actingAs($other)->getJson("/api/v1/tps/{$tp->slug}")->assertNotFound();

        // Partagé : dans l'espace public, révisable, mais pas modifiable par les autres.
        $this->actingAs($author)->patchJson("/api/v1/me/tps/{$tp->id}", ['isPublic' => true])->assertOk()->assertJsonPath('data.isPublic', true);
        $this->actingAs($other)->getJson('/api/v1/tps?space=public')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.author', 'Inès Roy')->assertJsonPath('data.0.isMine', false);
        $this->actingAs($other)->getJson('/api/v1/tps?space=public&q=biblio')->assertJsonCount(1, 'data');
        $this->actingAs($other)->getJson('/api/v1/tps?space=public&q=docker')->assertJsonCount(0, 'data');
        $detail = $this->actingAs($other)->getJson("/api/v1/tps/{$tp->slug}")->assertOk();
        $this->assertStringNotContainsString('annee < 1850', (string) json_encode($detail->json('data.exercises')));
        $this->actingAs($other)->patchJson("/api/v1/me/tps/{$tp->id}", ['isPublic' => false])->assertNotFound();
        $this->actingAs($other)->deleteJson("/api/v1/me/tps/{$platform->id}")->assertNotFound();

        // Points : l'auteur connaît les solutions, il n'en gagne pas ; les autres oui.
        $exercise = $tp->exercises()->firstOrFail();
        $this->actingAs($author)->postJson("/api/v1/tp-exercises/{$exercise->id}/attempts", ['sql' => 'SELECT titre FROM livres'])
            ->assertOk()->assertJsonPath('data.isCorrect', true)->assertJsonPath('data.points', 0);
        $this->actingAs($other)->postJson("/api/v1/tp-exercises/{$exercise->id}/attempts", ['sql' => 'SELECT titre FROM livres'])
            ->assertOk()->assertJsonPath('data.points', 10);

        // Suppression : le TP et son schéma du bac à sable disparaissent.
        $this->loader->shouldReceive('drop')->once()->with("tp_u{$tp->id}");
        $this->actingAs($author)->deleteJson("/api/v1/me/tps/{$tp->id}")->assertNoContent();
        $this->assertNull(Tp::find($tp->id));
    }

    public function test_the_sandbox_being_down_is_a_clear_503(): void
    {
        $this->loader->shouldReceive('load')->andThrow(new SandboxUnavailableException('connection refused'));
        $this->actingAs($this->student())->postJson('/api/v1/me/tps/import', ['markdown' => $this->example()])
            ->assertStatus(503)->assertJsonPath('message', 'Le bac à sable SQL est indisponible : réessaie dans un instant.');
        $this->getJson('/api/v1/me/tps')->assertOk(); // la session reste valide
    }
}
