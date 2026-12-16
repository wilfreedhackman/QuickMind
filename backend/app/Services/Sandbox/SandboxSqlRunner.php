<?php

namespace App\Services\Sandbox;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PDO;
use PDOException;

/**
 * SEUL composant autorisé à exécuter du SQL fourni par un utilisateur.
 * Base « revision_sandbox », rôle en lecture seule, transaction READ ONLY,
 * délai maximal et limite de lignes. Voir docs/06-moteur-tp-sql.md §4.
 */
class SandboxSqlRunner
{
    /** Connexion dédiée au bac à sable : jamais la connexion applicative. */
    public const CONNECTION = 'sandbox';

    /**
     * @throws MultipleStatementsException
     */
    public function run(string $schema, string $sql, ?int $maxRows = null): SqlResult
    {
        if (! preg_match('/^tp_[a-z0-9_]+$/', $schema)) {
            throw new InvalidArgumentException('Schéma de TP invalide.');
        }
        if (SqlStatementInspector::statementCount($sql) > 1) {
            throw new MultipleStatementsException;
        }
        if (! SqlStatementInspector::isReadQuery($sql)) {
            return SqlResult::failed(new SqlError(SqlError::READ_ONLY, 'Les TP sont en lecture seule : écris une requête SELECT.'));
        }

        $maxRows ??= (int) config('sandbox.max_rows', 1000);
        $timeout = (int) config('sandbox.statement_timeout_ms', 2000);
        $query = SqlStatementInspector::trimTerminator($sql);
        $pdo = DB::connection(self::CONNECTION)->getPdo();
        $started = hrtime(true);

        try {
            $pdo->exec('BEGIN TRANSACTION READ ONLY');
            $pdo->exec("SET LOCAL statement_timeout = '{$timeout}ms'");
            $pdo->exec('SET LOCAL search_path = "'.$schema.'"');
            // La requête commence à la ligne 2 : les numéros de ligne sont recalés dans cleanMessage().
            $stmt = $pdo->query("SELECT * FROM (\n".$query."\n) AS q LIMIT ".($maxRows + 1));
            if ($stmt === false) {
                return SqlResult::failed(new SqlError(SqlError::SYNTAX, 'Requête invalide.'));
            }

            $columns = [];
            for ($i = 0; $i < $stmt->columnCount(); $i++) {
                $meta = $stmt->getColumnMeta($i);
                $columns[] = (string) ($meta['name'] ?? "col{$i}");
            }
            /** @var list<list<mixed>> $rows */
            $rows = $stmt->fetchAll(PDO::FETCH_NUM);
            $duration = $this->elapsedMs($started);

            if (count($rows) > $maxRows) {
                return SqlResult::failed(new SqlError(SqlError::TOO_MANY_ROWS, "Plus de {$maxRows} lignes : ajoute un filtre."), $duration);
            }

            return new SqlResult($columns, $rows, $duration);
        } catch (PDOException $e) {
            return SqlResult::failed($this->toSqlError($e, $timeout), $this->elapsedMs($started));
        } finally {
            try {
                $pdo->exec('ROLLBACK');
            } catch (PDOException) {
                // Pas de transaction ouverte : rien à annuler.
            }
        }
    }

    private function toSqlError(PDOException $e, int $timeoutMs): SqlError
    {
        $state = (string) ($e->errorInfo[0] ?? $e->getCode());

        return match ($state) {
            '57014' => new SqlError(SqlError::TIMEOUT, 'La requête a dépassé '.rtrim(rtrim(number_format($timeoutMs / 1000, 1, ',', ''), '0'), ',').' secondes.'),
            '25006', '42501' => new SqlError(SqlError::READ_ONLY, 'Les TP sont en lecture seule.'),
            default => new SqlError(SqlError::SYNTAX, $this->cleanMessage($e)),
        };
    }

    /** « ERROR:  syntax error at or near "FORM"\nLINE 2: … » → message lisible, ligne recalée. */
    private function cleanMessage(PDOException $e): string
    {
        $raw = (string) ($e->errorInfo[2] ?? $e->getMessage());
        $lines = preg_split('/\R/', $raw) ?: [$raw];
        $first = trim((string) preg_replace('/^(SQLSTATE\[\w+\]: [^:]+: \d+ )?ERROR:\s*/', '', $lines[0]));
        $line = null;
        foreach ($lines as $l) {
            if (preg_match('/^LINE (\d+):/', $l, $m)) {
                $line = max(1, (int) $m[1] - 1);
            }
        }

        return $line ? "{$first} (ligne {$line})" : $first;
    }

    private function elapsedMs(int|float $started): int
    {
        return (int) round((hrtime(true) - $started) / 1e6);
    }
}
