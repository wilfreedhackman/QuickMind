<?php

namespace App\Services\Sandbox;

/**
 * Analyse textuelle d'une requête : nombre d'instructions et premier mot-clé.
 * Ignore les chaînes ('…', "…", $$…$$) et les commentaires (-- et /* *\/).
 * Ce n'est qu'un confort pour donner un message clair : la vraie protection reste
 * le rôle en lecture seule et la transaction READ ONLY (docs/06-moteur-tp-sql.md §4.1).
 */
final class SqlStatementInspector
{
    /** Retire commentaires et contenu des chaînes, en gardant la structure et les sauts de ligne. */
    public static function strip(string $sql): string
    {
        $out = '';
        $len = strlen($sql);
        $i = 0;
        while ($i < $len) {
            $c = $sql[$i];
            $next = $sql[$i + 1] ?? '';
            if ($c === '-' && $next === '-') {
                $end = strpos($sql, "\n", $i);
                $i = $end === false ? $len : $end;

                continue;
            }
            if ($c === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $out .= ' '.str_repeat("\n", substr_count(substr($sql, $i, ($end === false ? $len : $end + 2) - $i), "\n"));
                $i = $end === false ? $len : $end + 2;

                continue;
            }
            if ($c === "'" || $c === '"') {
                $j = $i + 1;
                while ($j < $len) {
                    if ($sql[$j] === $c) {
                        if (($sql[$j + 1] ?? '') === $c) {
                            $j += 2;

                            continue;
                        }
                        break;
                    }
                    $j++;
                }
                $out .= $c.$c.str_repeat("\n", substr_count(substr($sql, $i, $j - $i), "\n"));
                $i = $j + 1;

                continue;
            }
            if ($c === '$' && preg_match('/\G\$([A-Za-z_]\w*)?\$/', $sql, $m, 0, $i)) {
                $tag = $m[0];
                $end = strpos($sql, $tag, $i + strlen($tag));
                $stop = $end === false ? $len : $end + strlen($tag);
                $out .= "''".str_repeat("\n", substr_count(substr($sql, $i, $stop - $i), "\n"));
                $i = $stop;

                continue;
            }
            $out .= $c;
            $i++;
        }

        return $out;
    }

    public static function statementCount(string $sql): int
    {
        $parts = array_filter(
            explode(';', self::strip($sql)),
            fn (string $p) => trim($p) !== '',
        );

        return count($parts);
    }

    public static function firstKeyword(string $sql): string
    {
        $stripped = ltrim(self::strip($sql), " \t\n\r(");
        preg_match('/^[A-Za-z]+/', $stripped, $m);

        return mb_strtolower($m[0] ?? '');
    }

    /** Requêtes de lecture acceptées dans un TP. */
    public static function isReadQuery(string $sql): bool
    {
        return in_array(self::firstKeyword($sql), ['select', 'with', 'values', 'table'], true);
    }

    /** Retire le point-virgule final et les espaces. */
    public static function trimTerminator(string $sql): string
    {
        return rtrim(trim($sql), "; \t\n\r");
    }
}
