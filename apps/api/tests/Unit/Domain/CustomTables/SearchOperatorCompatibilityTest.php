<?php

namespace Tests\Unit\Domain\CustomTables;

use App\Domain\CustomTables\Service\SearchOperatorCompatibility;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use App\Domain\CustomTables\ValueObject\SearchOperatorCode;
use PHPUnit\Framework\TestCase;

final class SearchOperatorCompatibilityTest extends TestCase
{
    /**
     * column type ごとの検索 operator 仕様を DB なしで確認する。
     */
    public function test_allows_only_operators_supported_by_column_type(): void
    {
        $compatibility = new SearchOperatorCompatibility;

        $this->assertTrue($compatibility->allows(new ColumnTypeCode('text'), SearchOperatorCode::CONTAINS));
        $this->assertFalse($compatibility->allows(new ColumnTypeCode('text'), SearchOperatorCode::BETWEEN));

        $this->assertTrue($compatibility->allows(new ColumnTypeCode('number'), SearchOperatorCode::BETWEEN));
        $this->assertFalse($compatibility->allows(new ColumnTypeCode('number'), SearchOperatorCode::CONTAINS));

        $this->assertTrue($compatibility->allows(new ColumnTypeCode('boolean'), SearchOperatorCode::IS_TRUE));
        $this->assertFalse($compatibility->allows(new ColumnTypeCode('boolean'), SearchOperatorCode::EQUALS));

        $this->assertTrue($compatibility->allows(new ColumnTypeCode('date'), SearchOperatorCode::BEFORE));
        $this->assertFalse($compatibility->allows(new ColumnTypeCode('date'), SearchOperatorCode::STARTS_WITH));

        $this->assertTrue($compatibility->allows(new ColumnTypeCode('select'), SearchOperatorCode::IN));
        $this->assertFalse($compatibility->allows(new ColumnTypeCode('select'), SearchOperatorCode::GREATER_THAN));
    }

    /**
     * empty 判定は全 column type 共通の検索仕様として扱う。
     */
    public function test_allows_empty_operators_for_every_searchable_column_type(): void
    {
        $compatibility = new SearchOperatorCompatibility;

        foreach (['text', 'number', 'boolean', 'date', 'select'] as $type) {
            $columnType = new ColumnTypeCode($type);

            $this->assertTrue($compatibility->allows($columnType, SearchOperatorCode::IS_EMPTY));
            $this->assertTrue($compatibility->allows($columnType, SearchOperatorCode::IS_NOT_EMPTY));
        }
    }
}
