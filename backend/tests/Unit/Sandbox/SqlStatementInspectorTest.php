<?php

namespace Tests\Unit\Sandbox;

use App\Services\Sandbox\SqlStatementInspector as Inspector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SqlStatementInspectorTest extends TestCase
{
    /** @return array<string, array{string, int}> */
    public static function statements(): array
    {
        return [
            'une requête' => ['SELECT 1', 1],
            'point-virgule final' => ['SELECT 1;  ', 1],
            'deux requêtes' => ['SELECT 1; SELECT 2', 2],
            'point-virgule dans une chaîne' => ["SELECT ';' AS x", 1],
            'point-virgule en commentaire' => ["SELECT 1 -- ; DROP TABLE x\n", 1],
            'commentaire bloc' => ['SELECT /* ; */ 1', 1],
            'dollar quoting' => ['SELECT $$a;b$$', 1],
        ];
    }

    #[DataProvider('statements')]
    public function test_it_counts_statements(string $sql, int $expected): void
    {
        $this->assertSame($expected, Inspector::statementCount($sql));
    }

    public function test_it_recognises_read_queries(): void
    {
        $this->assertTrue(Inspector::isReadQuery("  -- liste\n select * from t"));
        $this->assertTrue(Inspector::isReadQuery('WITH x AS (SELECT 1) SELECT * FROM x'));
        $this->assertFalse(Inspector::isReadQuery('DELETE FROM t'));
        $this->assertFalse(Inspector::isReadQuery('/* select */ UPDATE t SET a = 1'));
    }
}
