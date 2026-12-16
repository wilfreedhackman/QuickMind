<?php

namespace Tests\Unit\WorkshopMarkdown;

use App\Services\Sandbox\AuthorScriptInspector;
use App\Services\WorkshopMarkdown\TpMarkdownParser;
use App\Services\WorkshopMarkdown\WorkshopMarkdownException;
use PHPUnit\Framework\TestCase;

class TpMarkdownParserTest extends TestCase
{
    private function example(): string
    {
        return (string) file_get_contents(__DIR__.'/../../../database/seeders/content/tp-bibliotheque.md');
    }

    /** @return list<string> */
    private function errorsOf(string $markdown): array
    {
        try {
            (new TpMarkdownParser)->parse($markdown);
        } catch (WorkshopMarkdownException $e) {
            return $e->errors;
        }
        $this->fail('Le fichier aurait dû être refusé.');
    }

    public function test_it_parses_the_reference_example(): void
    {
        $tp = (new TpMarkdownParser)->parse($this->example());

        $this->assertSame('Bibliothèque municipale', $tp['tp']['title']);
        $this->assertSame(2, $tp['tp']['difficulty']);
        $this->assertSame(40, $tp['tp']['duration_minutes']);
        $this->assertStringStartsWith('CREATE TABLE auteurs', $tp['schema_sql']);
        $this->assertStringStartsWith('INSERT INTO auteurs', $tp['seed_sql']);
        $this->assertSame(12, $tp['schema_line']);
        $this->assertCount(3, $tp['exercises']);

        [$first, $second, $third] = $tp['exercises'];
        $this->assertSame('Livres anciens', $first['title']);
        $this->assertSame('SELECT titre, annee FROM livres WHERE annee < 1850', $first['solution_sql']);
        $this->assertSame(['Filtre avec WHERE sur la colonne annee.'], $first['hints']);
        $this->assertCount(2, $second['hints']);
        $this->assertSame('ordered', $third['check_mode']);
        $this->assertSame(15, $third['max_points']);
        $this->assertStringContainsString('non rendus', $third['instructions']);
    }

    public function test_it_detects_tp_files(): void
    {
        $this->assertTrue(TpMarkdownParser::looksLikeTp($this->example()));
        $this->assertTrue(TpMarkdownParser::looksLikeTp("```markdown\n---\ntitre: X\ntype: TP SQL\n---\n"));
        $this->assertFalse(TpMarkdownParser::looksLikeTp("---\ntitre: Docker\ncategorie: reseaux\n---\n# Quiz\n"));
    }

    public function test_it_reports_errors_with_line_numbers(): void
    {
        $md = str_replace(
            ["Solution :\n```sql\nSELECT titre, annee FROM livres WHERE annee < 1850\n```", 'difficulte: 2'],
            ["Solution :\n```sql\nDELETE FROM livres\n```", 'difficulte: extrême'],
            $this->example(),
        );
        $errors = $this->errorsOf($md);

        $this->assertContains('Ligne 5 : difficulté « extrême » inconnue (choix : 1, 2, 3 ou facile, moyen, difficile).', $errors);
        $this->assertContains('Ligne 63 : la solution de « Livres anciens » doit être une requête SELECT.', $errors);
    }

    public function test_it_requires_a_schema_an_exercise_and_the_tp_type(): void
    {
        $errors = $this->errorsOf("---\ntitre: Vide\ndescription: Rien\n---\n");

        $this->assertContains('Section « # Schéma » manquante : elle contient le bloc ```sql des CREATE TABLE.', $errors);
        $this->assertContains('Aucun exercice : ajoute au moins une section « # Exercice : titre ».', $errors);
        $this->assertContains('En-tête : « type: tp-sql » est obligatoire pour un TP SQL.', $errors);
    }

    public function test_author_scripts_only_create_tables_and_insert_rows(): void
    {
        $this->assertSame([], AuthorScriptInspector::violations("CREATE TABLE t (id int PRIMARY KEY, prix numeric(6,2) CHECK (prix > 0.5));\n-- commentaire ; avec point-virgule\nINSERT INTO t VALUES (1, 2.5), (2, 'a;b');\nCREATE INDEX ON t (prix);"));

        $sql = "CREATE TABLE t (id int);\n\nDROP SCHEMA tp_jointures CASCADE;\nINSERT INTO tp_jointures.etudiants VALUES (1);\nRESET ROLE;\nINSERT INTO t VALUES (pg_read_file('x'));\nALTER TABLE t OWNER TO revision;";
        $messages = array_map(fn ($v) => "{$v['line']}: {$v['message']}", AuthorScriptInspector::violations($sql));

        $this->assertSame([
            '3: « DROP SCHEMA » n’est pas accepté : seulement CREATE TABLE, CREATE INDEX, CREATE TYPE, ALTER TABLE et INSERT INTO.',
            '4: les noms qualifiés (schema.table) ne sont pas acceptés : écris seulement le nom de la table.',
            '5: « RESET ROLE » n’est pas accepté : seulement CREATE TABLE, CREATE INDEX, CREATE TYPE, ALTER TABLE et INSERT INTO.',
            '6: la fonction « PG_READ_FILE » n’est pas autorisée.',
            '7: « OWNER TO » n’est pas autorisé dans un TP.',
        ], $messages);
    }
}
