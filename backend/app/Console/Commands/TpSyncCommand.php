<?php

namespace App\Console\Commands;

use App\Models\Tp;
use App\Models\TpExercise;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Charge les TP décrits dans database/tps/<slug>/ (tp.php, schema.sql, seed.sql) :
 *  1. met à jour les tables tps et tp_exercises ;
 *  2. recrée le schéma tp_<slug> dans la base bac à sable et donne SELECT au rôle lecteur.
 * Voir docs/06-moteur-tp-sql.md §6.
 */
class TpSyncCommand extends Command
{
    protected $signature = 'tp:sync {slug?* : un ou plusieurs TP (tous par défaut)} {--skip-sandbox : ne pas toucher à la base bac à sable}';

    protected $description = 'Synchronise les TP SQL (contenu + schémas du bac à sable)';

    public function handle(): int
    {
        $slugs = $this->argument('slug') ?: self::availableSlugs();
        $previous = null;

        foreach ($slugs as $slug) {
            $dir = database_path("tps/{$slug}");
            if (! is_file("{$dir}/tp.php")) {
                $this->error("TP introuvable : {$dir}/tp.php");

                return self::FAILURE;
            }
            /** @var array{code: string, title: string, summary: string, difficulty: int, duration_minutes: int, position: int, unlocks_after?: string|null, exercises: list<array{title: string, instructions: string, solution: string, check_mode?: string, hints?: list<string>, max_points?: int}>} $def */
            $def = require "{$dir}/tp.php";
            $schemaSql = (string) file_get_contents("{$dir}/schema.sql");
            $seedSql = (string) file_get_contents("{$dir}/seed.sql");

            $tp = DB::transaction(function () use ($slug, $def, $schemaSql, $seedSql, $previous) {
                $after = array_key_exists('unlocks_after', $def)
                    ? ($def['unlocks_after'] ? Tp::query()->where('slug', $def['unlocks_after'])->value('id') : null)
                    : $previous?->id;

                $tp = Tp::updateOrCreate(['slug' => $slug, 'owner_id' => null], [
                    'code' => $def['code'],
                    'title' => $def['title'],
                    'summary' => $def['summary'],
                    'difficulty' => $def['difficulty'],
                    'duration_minutes' => $def['duration_minutes'],
                    'position' => $def['position'],
                    'schema_sql' => $schemaSql,
                    'seed_sql' => $seedSql,
                    'published_at' => now(),
                    'unlocks_after_tp_id' => $after,
                ]);

                foreach ($def['exercises'] as $i => $ex) {
                    TpExercise::updateOrCreate(['tp_id' => $tp->id, 'position' => $i + 1], [
                        'title' => $ex['title'],
                        'instructions' => $ex['instructions'],
                        'solution_sql' => trim($ex['solution']),
                        'check_mode' => $ex['check_mode'] ?? 'unordered',
                        'hints' => $ex['hints'] ?? [],
                        'max_points' => $ex['max_points'] ?? 10,
                    ]);
                }
                $tp->exercises()->where('position', '>', count($def['exercises']))->delete();

                return $tp;
            });

            $this->components->info("{$def['code']} · {$def['title']} : ".count($def['exercises']).' exercices');

            if (! $this->option('skip-sandbox')) {
                try {
                    $this->syncSandbox($tp->sandboxSchema(), $schemaSql, $seedSql);
                    $this->components->twoColumnDetail("Bac à sable : schéma {$tp->sandboxSchema()}", '<fg=green>OK</>');
                } catch (Throwable $e) {
                    $this->components->warn("Bac à sable indisponible pour {$slug} : ".$e->getMessage());
                    $this->components->warn('La validation serveur des TP ne fonctionnera pas tant que « php artisan tp:sync » n’aura pas réussi.');
                }
            }
            $previous = $tp;
        }

        return self::SUCCESS;
    }

    /** @return list<string> */
    public static function availableSlugs(): array
    {
        // Triés par position : un TP doit exister avant celui qu'il débloque.
        $dirs = glob(database_path('tps/*'), GLOB_ONLYDIR) ?: [];
        usort($dirs, fn (string $a, string $b) => (require "{$a}/tp.php")['position'] <=> (require "{$b}/tp.php")['position']);

        return array_map('basename', $dirs);
    }

    private function syncSandbox(string $schema, string $schemaSql, string $seedSql): void
    {
        $db = DB::connection('sandbox_admin');
        $reader = (string) config('sandbox.reader_role');
        $q = fn (string $id) => '"'.str_replace('"', '""', $id).'"';

        $db->transaction(function () use ($db, $schema, $schemaSql, $seedSql, $reader, $q) {
            $db->unprepared("DROP SCHEMA IF EXISTS {$q($schema)} CASCADE");
            $db->unprepared("CREATE SCHEMA {$q($schema)}");
            $db->unprepared("SET LOCAL search_path = {$q($schema)}");
            $db->unprepared($schemaSql);
            $db->unprepared($seedSql);
            $db->unprepared("GRANT USAGE ON SCHEMA {$q($schema)} TO {$q($reader)}");
            $db->unprepared("GRANT SELECT ON ALL TABLES IN SCHEMA {$q($schema)} TO {$q($reader)}");
        });
    }
}
