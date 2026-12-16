<?php

namespace App\Services\WorkshopMarkdown;

use App\Services\Sandbox\AuthorScriptInspector;
use App\Services\Sandbox\SqlStatementInspector;

/**
 * Lit un TP SQL écrit en Markdown (docs/12-format-workshop-markdown.md, partie « TP SQL ») :
 *
 *   ---                         en-tête : type: tp-sql, titre, description, difficulte, duree
 *   # Schéma                    un bloc ```sql de CREATE TABLE
 *   # Données                   un bloc ```sql d'INSERT INTO (facultatif)
 *   # Exercice : <titre>        Points :, Ordre : (facultatifs), énoncé, Indice : …, Solution : ```sql
 *
 * Le parseur vérifie la forme (et que le SQL de l'auteur ne contient que des créations de
 * tables et des insertions) ; l'exécution réelle et la vérification des solutions se font
 * ensuite dans le bac à sable (ImportTp, SandboxTpLoader).
 *
 * @phpstan-type ParsedExercise array{title: string, instructions: string, hints: list<string>, solution_sql: string, check_mode: string, max_points: int, line: int}
 * @phpstan-type ParsedTp array{tp: array{title: string, summary: string, difficulty: int, duration_minutes: int}, schema_sql: string, schema_line: int, seed_sql: string, seed_line: int, exercises: list<ParsedExercise>}
 */
class TpMarkdownParser
{
    use ReadsMarkdown;

    public const MAX_LENGTH = 500_000;

    public const MAX_SQL_LENGTH = 300_000;

    private const DIFFICULTIES = [
        '1' => '1', 'facile' => '1', 'debutant' => '1', 'easy' => '1',
        '2' => '2', 'moyen' => '2', 'intermediaire' => '2', 'medium' => '2',
        '3' => '3', 'difficile' => '3', 'avance' => '3', 'hard' => '3', 'expert' => '3',
    ];

    private const CHECK_MODES = [
        'libre' => 'unordered', 'peu-importe' => 'unordered', 'non' => 'unordered', 'unordered' => 'unordered',
        'impose' => 'ordered', 'important' => 'ordered', 'oui' => 'ordered', 'ordered' => 'ordered', 'compte' => 'ordered',
        'alias-libres' => 'columns_any_name', 'noms-libres' => 'columns_any_name', 'colonnes-libres' => 'columns_any_name',
    ];

    /** Un fichier .md est-il un TP SQL ? (en-tête « type: tp-sql ») */
    public static function looksLikeTp(string $markdown): bool
    {
        return (bool) preg_match('/^\s*(?:```(?:markdown|md)?\s*)?---\s*\R(?:(?!---).*\R)*?\s*type\s*:\s*["\']?tp[\s_-]?sql/iu', ltrim($markdown, "\xEF\xBB\xBF"));
    }

    /**
     * @return ParsedTp
     *
     * @throws WorkshopMarkdownException
     */
    public function parse(string $markdown): array
    {
        $this->errors = [];
        if (mb_strlen($markdown) > self::MAX_LENGTH) {
            throw new WorkshopMarkdownException(['Le fichier est trop long (500 000 caractères au plus).']);
        }

        $lines = $this->lines($markdown);
        [$meta, $start] = $this->frontMatter($lines);

        $schema = $seed = null;
        $exercises = [];
        foreach ($this->sections($lines, $start) as $section) {
            match ($section['type']) {
                'schema' => $schema = $this->sqlBlock($section, 'Schéma'),
                'seed' => $seed = $this->sqlBlock($section, 'Données'),
                'exercise' => $exercises[] = $this->exercise($section),
            };
        }

        if ($schema === null) {
            $this->errors[] = 'Section « # Schéma » manquante : elle contient le bloc ```sql des CREATE TABLE.';
        }
        if ($exercises === []) {
            $this->errors[] = 'Aucun exercice : ajoute au moins une section « # Exercice : titre ».';
        }
        if (count($exercises) > 30) {
            $this->errors[] = 'Trop d’exercices : 30 au plus ('.count($exercises).' trouvés).';
        }

        $schema ??= ['sql' => '', 'line' => 1];
        $seed ??= ['sql' => '', 'line' => 1];
        foreach ([[$schema, 'Schéma'], [$seed, 'Données']] as [$block, $label]) {
            if (mb_strlen($block['sql']) > self::MAX_SQL_LENGTH) {
                $this->errors[] = "{$label} : script trop long (300 000 caractères au plus).";
            }
            foreach (AuthorScriptInspector::violations($block['sql']) as $v) {
                $this->errors[] = 'Ligne '.($block['line'] + $v['line'] - 1)." ({$label}) : {$v['message']}";
            }
        }

        $tp = $this->tp($meta, $exercises);

        if ($this->errors !== []) {
            throw new WorkshopMarkdownException(array_slice($this->errors, 0, 20));
        }

        return [
            'tp' => $tp,
            'schema_sql' => $schema['sql'],
            'schema_line' => $schema['line'],
            'seed_sql' => $seed['sql'],
            'seed_line' => $seed['line'],
            'exercises' => $exercises,
        ];
    }

    /**
     * @param  list<string>  $lines
     * @return list<array{type: 'schema'|'seed'|'exercise', title: string, line: int, body: list<array{text: string, line: int}>}>
     */
    private function sections(array $lines, int $start): array
    {
        $sections = [];
        $current = null;
        $inFence = false;
        for ($i = $start; $i < count($lines); $i++) {
            $line = $lines[$i];
            if (preg_match('/^\s*(```|~~~)/', $line)) {
                $inFence = ! $inFence;
            }
            if (! $inFence && preg_match('/^#\s+(.+?)\s*#*\s*$/u', $line, $m)) {
                $h = $this->key($m[1]);
                $type = match (true) {
                    (bool) preg_match('/^(schema|structure|tables|creation-des-tables)$/', $h) => 'schema',
                    (bool) preg_match('/^(donnees|data|jeu-de-donnees|insertions|seed)$/', $h) => 'seed',
                    (bool) preg_match('/^exercice\b/', $h) => 'exercise',
                    default => null,
                };
                if ($type === null) {
                    $this->errors[] = 'Ligne '.($i + 1).' : section inconnue « # '.$m[1].' » (attendu : « # Schéma », « # Données » ou « # Exercice : titre »).';
                    $current = -1;

                    continue;
                }
                $title = trim((string) preg_replace('/^exercice\s*(\d+)?\s*[:.\-–—]?\s*/iu', '', $m[1]));
                $sections[] = ['type' => $type, 'title' => $title, 'line' => $i + 1, 'body' => []];
                $current = count($sections) - 1;

                continue;
            }
            if ($current === null) {
                if (trim($line) !== '') {
                    $this->errors[] = 'Ligne '.($i + 1).' : texte hors section. Commence par « # Schéma ».';
                    $current = -1;
                }

                continue;
            }
            if ($current >= 0) {
                $sections[$current]['body'][] = ['text' => $line, 'line' => $i + 1];
            }
        }

        return $sections;
    }

    /**
     * Contenu des blocs de code de la section (concaténés), et la ligne du fichier où commence le SQL.
     *
     * @param  array{type: string, title: string, line: int, body: list<array{text: string, line: int}>}  $section
     * @return array{sql: string, line: int}
     */
    private function sqlBlock(array $section, string $label): array
    {
        $sql = [];
        $first = null;
        $inFence = false;
        foreach ($section['body'] as $row) {
            if (preg_match('/^\s*(```|~~~)/', $row['text'])) {
                $inFence = ! $inFence;

                continue;
            }
            if ($inFence) {
                $first ??= $row['line'];
                $sql[] = $row['text'];
            }
        }
        if ($first === null) {
            $this->errors[] = "Ligne {$section['line']} : la section « {$label} » doit contenir un bloc ```sql.";

            return ['sql' => '', 'line' => $section['line']];
        }

        return ['sql' => trim(implode("\n", $sql), "\n"), 'line' => $first];
    }

    /**
     * @param  array{type: string, title: string, line: int, body: list<array{text: string, line: int}>}  $section
     * @return ParsedExercise
     */
    private function exercise(array $section): array
    {
        $title = $section['title'];
        $where = "Ligne {$section['line']} : exercice « {$title} »";
        if ($title === '') {
            $this->errors[] = "Ligne {$section['line']} : l’exercice n’a pas de titre (« # Exercice : titre »).";
        }
        $this->maxLength($title, 120, "{$where} : titre");

        $instructions = $hints = [];
        $points = 10;
        $mode = 'unordered';
        $solution = [];
        $state = 'meta'; // meta → text → hint → solution
        $inFence = false;
        $solutionLine = null;

        foreach ($section['body'] as $row) {
            $text = $row['text'];
            if ($state === 'solution') {
                if (preg_match('/^\s*(```|~~~)/', $text)) {
                    $inFence = ! $inFence;

                    continue;
                }
                if ($inFence || trim($text) !== '') {
                    $solutionLine ??= $row['line'];
                    $solution[] = $text;
                }

                continue;
            }
            if (preg_match('/^\s*[*_]*(points?|ordre|mode|indice|solution)[*_]*\s*:\s*(.*)$/iu', $text, $m)) {
                $label = $this->key($m[1]);
                $value = trim($m[2]);
                if ($label === 'solution') {
                    $state = 'solution';
                    if ($value !== '') {
                        $solutionLine = $row['line'];
                        $solution[] = $value;
                    }
                } elseif ($label === 'indice') {
                    $state = 'hint';
                    $hints[] = $value;
                } elseif (str_starts_with($label, 'point')) {
                    $points = (int) $value;
                    if ($points < 1 || $points > 100) {
                        $this->errors[] = "Ligne {$row['line']} : points « {$value} » hors limites (1 à 100).";
                        $points = 10;
                    }
                } else {
                    $mode = $this->choice(['value' => $value, 'line' => $row['line']], self::CHECK_MODES, 'unordered', 'ordre', 'libre, imposé, alias libres');
                }

                continue;
            }
            if ($state === 'hint' && trim($text) !== '' && $hints !== []) {
                $hints[count($hints) - 1] .= ' '.trim($text);

                continue;
            }
            if ($state === 'meta' && trim($text) === '') {
                continue;
            }
            $state = $state === 'hint' ? 'hint' : 'text';
            $instructions[] = $text;
        }

        $instructionsText = trim(implode("\n", $instructions));
        $solutionSql = SqlStatementInspector::trimTerminator(implode("\n", $solution));
        $hints = array_values(array_filter(array_map('trim', $hints), fn (string $h) => $h !== ''));

        if ($instructionsText === '') {
            $this->errors[] = "{$where} : l’énoncé est vide.";
        }
        $this->maxLength($instructionsText, 2000, "{$where} : énoncé");
        if (count($hints) > 5) {
            $this->errors[] = "{$where} : 5 indices au plus.";
        }
        foreach ($hints as $h) {
            $this->maxLength($h, 500, "{$where} : indice");
        }
        $line = $solutionLine ?? $section['line'];
        if ($solutionSql === '') {
            $this->errors[] = "{$where} : « Solution : » suivie d’un bloc ```sql est obligatoire.";
        } elseif (SqlStatementInspector::statementCount($solutionSql) > 1) {
            $this->errors[] = "Ligne {$line} : la solution de « {$title} » doit être une seule requête.";
        } elseif (! SqlStatementInspector::isReadQuery($solutionSql)) {
            $this->errors[] = "Ligne {$line} : la solution de « {$title} » doit être une requête SELECT.";
        }
        $this->maxLength($solutionSql, 5000, "{$where} : solution");

        return [
            'title' => $title,
            'instructions' => $instructionsText,
            'hints' => $hints,
            'solution_sql' => $solutionSql,
            'check_mode' => $mode,
            'max_points' => $points,
            'line' => $line,
        ];
    }

    /**
     * @param  array<string, array{value: string, line: int}>  $meta
     * @param  list<ParsedExercise>  $exercises
     * @return array{title: string, summary: string, difficulty: int, duration_minutes: int}
     */
    private function tp(array $meta, array $exercises): array
    {
        $get = fn (string ...$keys) => array_values(array_filter(array_map(fn ($k) => $meta[$k] ?? null, $keys)))[0] ?? null;

        $type = $get('type')['value'] ?? '';
        if (! preg_match('/^tp[\s_-]?sql$/i', $type)) {
            $this->errors[] = 'En-tête : « type: tp-sql » est obligatoire pour un TP SQL.';
        }
        $title = $get('titre', 'title')['value'] ?? '';
        $summary = $get('description', 'resume', 'summary')['value'] ?? '';
        if ($title === '') {
            $this->errors[] = 'En-tête : « titre: … » est obligatoire.';
        }
        if ($summary === '') {
            $this->errors[] = 'En-tête : « description: … » est obligatoire (une phrase).';
        }
        $this->maxLength($title, 120, 'En-tête : titre');
        $this->maxLength($summary, 500, 'En-tête : description');

        $difficulty = (int) $this->choice($get('difficulte', 'difficulty', 'niveau'), self::DIFFICULTIES, '1', 'difficulté', '1, 2, 3 ou facile, moyen, difficile');
        $durationMeta = $get('duree', 'duration');
        $duration = $durationMeta !== null
            ? $this->minutes($durationMeta['value'], $durationMeta['line'])
            : max(10, (int) (ceil(count($exercises) * 8 / 5) * 5));

        return ['title' => $title, 'summary' => $summary, 'difficulty' => $difficulty, 'duration_minutes' => $duration];
    }
}
