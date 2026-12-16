<?php

namespace App\Actions\Studio;

use App\Http\Resources\TpDetailResource;
use App\Models\Tp;
use App\Models\User;
use App\Services\Sandbox\SandboxLoadException;
use App\Services\Sandbox\SandboxSqlRunner;
use App\Services\Sandbox\SandboxTpLoader;
use App\Services\Sandbox\SandboxUnavailableException;
use App\Services\WorkshopMarkdown\TpMarkdownParser;
use App\Services\WorkshopMarkdown\WorkshopMarkdownException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Crée un TP SQL à partir d'un fichier Markdown (docs/12, partie « TP SQL »).
 *
 * 1. Analyse du fichier (TpMarkdownParser) ;
 * 2. chargement du schéma et des données dans le bac à sable, avec le rôle propre au TP ;
 * 3. chaque solution est exécutée par SandboxSqlRunner : elle doit réussir et renvoyer des lignes.
 *
 * L'aperçu fait la même vérification dans un schéma jetable, supprimé aussitôt.
 *
 * @phpstan-import-type ParsedTp from TpMarkdownParser
 */
class ImportTp
{
    public function __construct(
        private readonly TpMarkdownParser $parser,
        private readonly SandboxTpLoader $loader,
        private readonly SandboxSqlRunner $runner,
    ) {}

    /**
     * @return array{title: string, summary: string, difficulty: int, durationMinutes: int, tables: list<array{name: string, columns: list<array{name: string, type: string, key: string|null}>}>, exercises: list<array{title: string, hintsCount: int, maxPoints: int}>}
     *
     * @throws WorkshopMarkdownException
     * @throws SandboxUnavailableException
     */
    public function preview(string $markdown): array
    {
        $parsed = $this->parser->parse($markdown);
        $schema = 'tp_check_'.Str::lower(Str::random(12));
        try {
            $this->check($schema, $parsed);
        } finally {
            $this->dropQuietly($schema);
        }

        return [
            'title' => $parsed['tp']['title'],
            'summary' => $parsed['tp']['summary'],
            'difficulty' => $parsed['tp']['difficulty'],
            'durationMinutes' => $parsed['tp']['duration_minutes'],
            'tables' => TpDetailResource::describeTables($parsed['schema_sql']),
            'exercises' => array_map(fn (array $e) => [
                'title' => $e['title'], 'hintsCount' => count($e['hints']), 'maxPoints' => $e['max_points'],
            ], $parsed['exercises']),
        ];
    }

    /**
     * @throws WorkshopMarkdownException
     * @throws SandboxUnavailableException
     */
    public function handle(User $owner, string $markdown): Tp
    {
        $parsed = $this->parser->parse($markdown);

        return DB::transaction(function () use ($owner, $parsed) {
            $tp = Tp::create($parsed['tp'] + [
                'owner_id' => $owner->id,
                'is_public' => false,
                'code' => 'SQL',
                'slug' => $this->uniqueSlug($parsed['tp']['title']),
                'schema_sql' => $parsed['schema_sql'],
                'seed_sql' => $parsed['seed_sql'],
                'position' => (int) Tp::query()->where('owner_id', $owner->id)->max('position') + 1,
                'published_at' => now(),
            ]);
            foreach ($parsed['exercises'] as $i => $e) {
                $tp->exercises()->create([
                    'position' => $i + 1,
                    'title' => $e['title'],
                    'instructions' => $e['instructions'],
                    'solution_sql' => $e['solution_sql'],
                    'check_mode' => $e['check_mode'],
                    'hints' => $e['hints'],
                    'max_points' => $e['max_points'],
                ]);
            }

            try {
                $this->check($tp->sandboxSchema(), $parsed);
            } catch (Throwable $e) {
                // La transaction annule le TP ; le schéma du bac à sable est supprimé ici.
                $this->dropQuietly($tp->sandboxSchema());

                throw $e;
            }

            return $tp;
        });
    }

    /** Supprime le schéma d'un TP d'utilisateur (après suppression du TP). */
    public function forget(Tp $tp): void
    {
        if ($tp->owner_id !== null) {
            $this->dropQuietly($tp->sandboxSchema());
        }
    }

    /**
     * @param  ParsedTp  $parsed
     *
     * @throws WorkshopMarkdownException
     * @throws SandboxUnavailableException
     */
    private function check(string $schema, array $parsed): void
    {
        try {
            $this->loader->load($schema, $parsed['schema_sql'], $parsed['seed_sql']);
        } catch (SandboxLoadException $e) {
            $start = $e->part === 'schema' ? $parsed['schema_line'] : $parsed['seed_line'];
            $label = $e->part === 'schema' ? 'Schéma' : 'Données';
            $where = $e->scriptLine !== null ? 'Ligne '.($start + $e->scriptLine - 1)." ({$label})" : $label;

            throw new WorkshopMarkdownException(["{$where} : {$e->getMessage()}"]);
        }

        $errors = [];
        foreach ($parsed['exercises'] as $exercise) {
            $result = $this->runner->run($schema, $exercise['solution_sql']);
            if ($result->error !== null) {
                $errors[] = "Ligne {$exercise['line']} : la solution de « {$exercise['title']} » échoue : {$result->error->message}";
            } elseif ($result->rowCount() === 0) {
                $errors[] = "Ligne {$exercise['line']} : la solution de « {$exercise['title']} » ne renvoie aucune ligne : complète les données ou corrige la requête.";
            }
        }
        if ($errors !== []) {
            throw new WorkshopMarkdownException(array_slice($errors, 0, 20));
        }
    }

    private function dropQuietly(string $schema): void
    {
        try {
            $this->loader->drop($schema);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title) ?: 'tp', 70, '');
        $slug = $base;
        for ($i = 2; Tp::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
