<?php

namespace App\Services\Sandbox;

/** Résultat d'une requête exécutée dans le bac à sable : des lignes, ou une erreur. */
final class SqlResult
{
    /**
     * @param  list<string>  $columns
     * @param  list<list<mixed>>  $rows
     */
    public function __construct(
        public readonly array $columns = [],
        public readonly array $rows = [],
        public readonly int $durationMs = 0,
        public readonly ?SqlError $error = null,
    ) {}

    public static function failed(SqlError $error, int $durationMs = 0): self
    {
        return new self(durationMs: $durationMs, error: $error);
    }

    public function rowCount(): int
    {
        return count($this->rows);
    }

    public function failedWith(): ?SqlError
    {
        return $this->error;
    }
}
