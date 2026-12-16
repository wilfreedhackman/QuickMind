<?php

namespace Tests\Unit\Sandbox;

use App\Enums\CheckMode;
use App\Services\Sandbox\ResultComparator;
use App\Services\Sandbox\SqlResult;
use App\Services\TpProgressService;
use PHPUnit\Framework\TestCase;

class ResultComparatorTest extends TestCase
{
    private function compare(SqlResult $expected, SqlResult $actual, CheckMode $mode = CheckMode::Unordered): ?array
    {
        return (new ResultComparator)->compare($expected, $actual, $mode);
    }

    public function test_same_rows_in_any_order_match_when_order_does_not_matter(): void
    {
        $expected = new SqlResult(['nom'], [['Awa'], ['Noah']]);
        $this->assertNull($this->compare($expected, new SqlResult(['nom'], [['Noah'], ['Awa']])));
        $this->assertSame('order', $this->compare($expected, new SqlResult(['nom'], [['Noah'], ['Awa']]), CheckMode::Ordered)['reason']);
    }

    public function test_numbers_are_normalised(): void
    {
        $this->assertNull($this->compare(new SqlResult(['moy'], [['12.50']]), new SqlResult(['moy'], [[12.5]])));
    }

    public function test_differences_are_explained(): void
    {
        $expected = new SqlResult(['nom'], [['Awa'], ['Noah']]);

        $this->assertSame('columns', $this->compare($expected, new SqlResult(['id'], [[1], [2]]))['reason']);
        $this->assertSame(['reason' => 'row_count', 'expected' => 2, 'actual' => 1], $this->compare($expected, new SqlResult(['nom'], [['Awa']])));

        $diff = $this->compare($expected, new SqlResult(['nom'], [['Awa'], ['Lina']]));
        $this->assertSame('values', $diff['reason']);
        $this->assertSame([['Noah']], $diff['expected']);
        $this->assertSame([['Lina']], $diff['actual']);
    }

    public function test_column_names_are_free_in_columns_any_name_mode(): void
    {
        $this->assertNull($this->compare(new SqlResult(['count'], [[3]]), new SqlResult(['total'], [[3]]), CheckMode::ColumnsAnyName));
    }

    public function test_hint_penalty_is_25_percent_with_a_floor(): void
    {
        $this->assertSame(10, TpProgressService::pointsFor(10, 0));
        $this->assertSame(8, TpProgressService::pointsFor(10, 1));
        $this->assertSame(5, TpProgressService::pointsFor(10, 2));
        $this->assertSame(3, TpProgressService::pointsFor(10, 5));
    }
}
