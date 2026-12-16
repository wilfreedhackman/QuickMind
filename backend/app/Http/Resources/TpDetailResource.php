<?php

namespace App\Http\Resources;

use App\Models\Tp;
use App\Models\TpExercise;
use App\Services\TpProgressService;
use Illuminate\Http\Request;

/**
 * Détail d'un TP : schéma, données de départ et exercices SANS solution.
 * Contrat : #/components/schemas/TpDetail
 *
 * @mixin Tp
 */
class TpDetailResource extends TpSummaryResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $progress = app(TpProgressService::class);
        $solved = $progress->solvedExerciseIds($user, $this->resource);
        $revealed = $progress->revealedHints($user, $this->resource);
        $currentFound = false;

        return parent::toArray($request) + [
            'schemaSql' => $this->schema_sql,
            'seedSql' => $this->seed_sql,
            'tables' => self::describeTables($this->schema_sql),
            'exercises' => $this->exercises->map(function (TpExercise $e) use ($solved, $revealed, &$currentFound) {
                $done = in_array($e->id, $solved, true);
                $status = $done ? 'done' : ($currentFound ? 'todo' : 'current');
                if (! $done) {
                    $currentFound = true;
                }
                $shown = $revealed->get($e->id, []);

                return [
                    'id' => $e->id,
                    'position' => $e->position,
                    'title' => $e->title,
                    'instructions' => $e->instructions,
                    'hintsCount' => count($e->hints),
                    'revealedHints' => array_map(fn (int $i) => $e->hints[$i] ?? '', $shown),
                    'maxPoints' => $e->max_points,
                    'orderMatters' => $e->check_mode->value === 'ordered',
                    'status' => $status,
                ];
            })->values(),
        ];
    }

    /**
     * Extrait tables, colonnes, PK et FK des CREATE TABLE du schéma (affichage seulement).
     *
     * @return list<array{name: string, columns: list<array{name: string, type: string, key: string|null}>}>
     */
    public static function describeTables(string $schemaSql): array
    {
        preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?"?(\w+)"?\s*\((.*?)\)\s*;/is', $schemaSql, $matches, PREG_SET_ORDER);
        $tables = [];
        foreach ($matches as $m) {
            $columns = [];
            foreach (preg_split('/,\s*(?![^()]*\))/', $m[2]) ?: [] as $def) {
                $def = trim($def);
                if ($def === '' || preg_match('/^(PRIMARY|FOREIGN|UNIQUE|CONSTRAINT|CHECK)\b/i', $def)) {
                    continue;
                }
                if (! preg_match('/^"?(\w+)"?\s+([\w]+(?:\s*\([^)]*\))?)/', $def, $c)) {
                    continue;
                }
                $key = preg_match('/PRIMARY\s+KEY/i', $def) ? 'PK' : (preg_match('/REFERENCES/i', $def) ? 'FK' : null);
                $columns[] = ['name' => $c[1], 'type' => mb_strtolower($c[2]), 'key' => $key];
            }
            // Clé primaire composée déclarée en fin de table.
            if (preg_match('/PRIMARY\s+KEY\s*\(([^)]+)\)/i', $m[2], $pk)) {
                $pkCols = array_map(fn ($s) => trim($s, ' "'), explode(',', $pk[1]));
                foreach ($columns as &$col) {
                    if (in_array($col['name'], $pkCols, true) && $col['key'] === null) {
                        $col['key'] = 'PK';
                    }
                }
                unset($col);
            }
            $tables[] = ['name' => $m[1], 'columns' => $columns];
        }

        return $tables;
    }
}
