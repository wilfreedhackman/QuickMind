<?php

namespace App\Services\Sandbox;

use App\Enums\CheckMode;

/**
 * Compare le résultat de l'étudiant à celui de la solution (docs/06-moteur-tp-sql.md §4.3).
 * Renvoie null si les résultats concordent, sinon un « diff » pédagogique
 * (jamais la solution complète : 3 lignes maximum).
 */
final class ResultComparator
{
    private const SAMPLE = 3;

    /** @return array{reason: string, expected: mixed, actual: mixed}|null */
    public function compare(SqlResult $expected, SqlResult $actual, CheckMode $mode): ?array
    {
        $expCols = array_map('mb_strtolower', $expected->columns);
        $actCols = array_map('mb_strtolower', $actual->columns);

        if (count($expCols) !== count($actCols) || ($mode !== CheckMode::ColumnsAnyName && $expCols !== $actCols)) {
            return ['reason' => 'columns', 'expected' => $expected->columns, 'actual' => $actual->columns];
        }

        if ($expected->rowCount() !== $actual->rowCount()) {
            return ['reason' => 'row_count', 'expected' => $expected->rowCount(), 'actual' => $actual->rowCount()];
        }

        $exp = array_map(fn (array $r) => $this->normalizeRow($r), $expected->rows);
        $act = array_map(fn (array $r) => $this->normalizeRow($r), $actual->rows);

        if ($mode === CheckMode::Ordered && $exp === $act) {
            return null;
        }

        $expKeys = array_map(fn (array $r) => json_encode($r), $exp);
        $actKeys = array_map(fn (array $r) => json_encode($r), $act);
        $sortedExp = $expKeys;
        $sortedAct = $actKeys;
        sort($sortedExp);
        sort($sortedAct);

        if ($sortedExp === $sortedAct) {
            return $mode === CheckMode::Ordered
                ? ['reason' => 'order', 'expected' => array_slice($exp, 0, self::SAMPLE), 'actual' => array_slice($act, 0, self::SAMPLE)]
                : null;
        }

        return [
            'reason' => 'values',
            'expected' => array_slice($this->difference($exp, $expKeys, $actKeys), 0, self::SAMPLE),
            'actual' => array_slice($this->difference($act, $actKeys, $expKeys), 0, self::SAMPLE),
        ];
    }

    /**
     * Lignes de $rows absentes de l'autre jeu (multiensemble).
     *
     * @param  list<list<string|null>>  $rows
     * @param  list<string|false>  $keys
     * @param  list<string|false>  $otherKeys
     * @return list<list<string|null>>
     */
    private function difference(array $rows, array $keys, array $otherKeys): array
    {
        $counts = array_count_values(array_map('strval', $otherKeys));
        $missing = [];
        foreach ($keys as $i => $key) {
            $k = (string) $key;
            if (($counts[$k] ?? 0) > 0) {
                $counts[$k]--;
            } else {
                $missing[] = $rows[$i];
            }
        }

        return $missing;
    }

    /**
     * @param  list<mixed>  $row
     * @return list<string|null>
     */
    private function normalizeRow(array $row): array
    {
        return array_map(fn ($v) => $this->normalize($v), $row);
    }

    private function normalize(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))) {
            $n = round((float) $value, 6);

            return rtrim(rtrim(number_format($n, 6, '.', ''), '0'), '.');
        }

        return rtrim((string) $value);
    }
}
