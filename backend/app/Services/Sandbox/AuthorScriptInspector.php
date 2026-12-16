<?php

namespace App\Services\Sandbox;

/**
 * Contrôle du SQL écrit par l'AUTEUR d'un TP (schéma et données, import Markdown).
 * Seules les créations de tables, d'index et de types énumérés, les ALTER TABLE simples et les
 * INSERT sont acceptés, sans nom qualifié par un schéma ni fonction système.
 *
 * C'est une première barrière, pour des messages clairs : la vraie protection est le rôle
 * PostgreSQL propre au TP, sans aucun droit hors de son schéma (SandboxTpLoader, docs/06 §6).
 */
final class AuthorScriptInspector
{
    private const ALLOWED = [
        'create table', 'create unlogged table', 'create index', 'create unique index',
        'create type', 'alter table', 'insert into', 'comment on',
    ];

    private const FORBIDDEN = [
        '/\b(pg_\w+|lo_\w+|dblink\w*|set_config|current_setting|query_to_xml\w*|table_to_xml\w*|cursor_to_xml|database_to_xml\w*|schema_to_xml\w*)\s*\(/i' => 'la fonction « %s » n’est pas autorisée.',
        '/\b(owner\s+to|set\s+schema|tablespace|trigger|rule|policy|security)\b/i' => '« %s » n’est pas autorisé dans un TP.',
    ];

    private const MAX_STATEMENTS = 5000;

    /** @return list<array{line: int, message: string}> */
    public static function violations(string $sql): array
    {
        $stripped = SqlStatementInspector::strip($sql);
        $out = [];
        $offset = 0;
        $count = 0;
        foreach (explode(';', $stripped) as $statement) {
            // Ligne (dans le script) du premier caractère de l'instruction.
            $lead = strlen($statement) - strlen(ltrim($statement));
            $line = 1 + substr_count(substr($stripped, 0, $offset + $lead), "\n");
            $offset += strlen($statement) + 1;
            $text = trim($statement);
            if ($text === '') {
                continue;
            }
            if (++$count > self::MAX_STATEMENTS) {
                $out[] = ['line' => $line, 'message' => 'trop d’instructions ('.self::MAX_STATEMENTS.' au plus).'];
                break;
            }
            $head = mb_strtolower((string) preg_replace('/\s+/', ' ', substr($text, 0, 40)));
            $allowed = array_filter(self::ALLOWED, fn (string $a) => str_starts_with($head, $a));
            if ($allowed === []) {
                $word = mb_strtoupper(implode(' ', array_slice(explode(' ', $head), 0, 2)));
                $out[] = ['line' => $line, 'message' => "« {$word} » n’est pas accepté : seulement CREATE TABLE, CREATE INDEX, CREATE TYPE, ALTER TABLE et INSERT INTO."];

                continue;
            }
            if (preg_match('/[A-Za-z_"]\s*\.\s*[A-Za-z_"]/', $text, $m)) {
                $out[] = ['line' => $line, 'message' => 'les noms qualifiés (schema.table) ne sont pas acceptés : écris seulement le nom de la table.'];

                continue;
            }
            foreach (self::FORBIDDEN as $pattern => $message) {
                if (preg_match($pattern, $text, $m)) {
                    $out[] = ['line' => $line, 'message' => sprintf($message, mb_strtoupper($m[1]))];
                    break;
                }
            }
            if (count($out) >= 10) {
                break;
            }
        }

        return $out;
    }
}
