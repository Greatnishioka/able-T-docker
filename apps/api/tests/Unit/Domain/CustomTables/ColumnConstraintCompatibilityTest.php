<?php

namespace Tests\Unit\Domain\CustomTables;

use App\Domain\CustomTables\Service\ColumnConstraintCompatibility;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use PHPUnit\Framework\TestCase;

final class ColumnConstraintCompatibilityTest extends TestCase
{
    /**
     * 何をテストしているか: column type ごとに許可される constraint code を DB なしで確認する。
     * どの仕様をテストしているか: どの constraint が どの column type に許可されるかという domain policy の regression を検知する。
     */
    public function test_allows_only_constraints_supported_by_column_type(): void
    {
        $compatibility = new ColumnConstraintCompatibility;

        $this->assertTrue($compatibility->allows(new ColumnTypeCode('number'), 'min'));
        $this->assertTrue($compatibility->allows(new ColumnTypeCode('number'), 'max'));
        $this->assertTrue($compatibility->allows(new ColumnTypeCode('number'), 'integer'));
        $this->assertTrue($compatibility->allows(new ColumnTypeCode('number'), 'decimal'));
        $this->assertFalse($compatibility->allows(new ColumnTypeCode('number'), 'regex'));

        $this->assertTrue($compatibility->allows(new ColumnTypeCode('text'), 'min_length'));
        $this->assertTrue($compatibility->allows(new ColumnTypeCode('text'), 'max_length'));
        $this->assertTrue($compatibility->allows(new ColumnTypeCode('text'), 'contains'));
        $this->assertTrue($compatibility->allows(new ColumnTypeCode('text'), 'regex'));
        $this->assertFalse($compatibility->allows(new ColumnTypeCode('text'), 'min'));

        $this->assertTrue($compatibility->allows(new ColumnTypeCode('date'), 'before'));
        $this->assertTrue($compatibility->allows(new ColumnTypeCode('date'), 'after'));
        $this->assertFalse($compatibility->allows(new ColumnTypeCode('date'), 'contains'));

        $this->assertTrue($compatibility->allows(new ColumnTypeCode('select'), 'in_options'));
        $this->assertFalse($compatibility->allows(new ColumnTypeCode('select'), 'before'));

        $this->assertFalse($compatibility->allows(new ColumnTypeCode('boolean'), 'min'));
    }

    /**
     * 何をテストしているか: column type ごとの許可 constraint code 一覧を取得できることを確認する。
     * どの仕様をテストしているか: 許可集合を一覧として公開し、未知 type には空配列を返す regression を検知する。
     */
    public function test_codes_for_returns_allowed_constraint_codes_per_type(): void
    {
        $compatibility = new ColumnConstraintCompatibility;

        $this->assertSame(['min', 'max', 'integer', 'decimal'], $compatibility->codesFor(new ColumnTypeCode('number')));
        $this->assertSame(['min_length', 'max_length', 'contains', 'regex'], $compatibility->codesFor(new ColumnTypeCode('text')));
        $this->assertSame(['before', 'after'], $compatibility->codesFor(new ColumnTypeCode('date')));
        $this->assertSame(['in_options'], $compatibility->codesFor(new ColumnTypeCode('select')));
        $this->assertSame([], $compatibility->codesFor(new ColumnTypeCode('boolean')));
    }
}
