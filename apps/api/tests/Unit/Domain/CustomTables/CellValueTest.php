<?php

namespace Tests\Unit\Domain\CustomTables;

use App\Domain\CustomTables\ValueObject\Cell\BooleanCellValue;
use App\Domain\CustomTables\ValueObject\Cell\DateCellValue;
use App\Domain\CustomTables\ValueObject\Cell\NumberCellValue;
use App\Domain\CustomTables\ValueObject\Cell\SelectCellValue;
use App\Domain\CustomTables\ValueObject\Cell\TextCellValue;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionUuid;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CellValueTest extends TestCase
{
    /**
     * TextCellValue が空文字を拒否する仕様を確認する。
     * 空文字は Factory で null として扱うため VO に到達した時点で不正である regression を検知する。
     */
    public function test_text_cell_value_rejects_empty_string(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TextCellValue('');
    }

    /**
     * TextCellValue が任意の非空 string を保持する仕様を確認する。
     */
    public function test_text_cell_value_keeps_non_empty_string(): void
    {
        $value = new TextCellValue('hello');

        $this->assertSame('hello', $value->value);
    }

    /**
     * NumberCellValue が int / float / numeric string を全て string に正規化する仕様を確認する。
     * DB precision を保つために string で保持する regression を検知する。
     */
    public function test_number_cell_value_normalizes_to_string(): void
    {
        $this->assertSame('10', (new NumberCellValue(10))->value);
        $this->assertSame('1.5', (new NumberCellValue(1.5))->value);
        $this->assertSame('42', (new NumberCellValue('42'))->value);
    }

    /**
     * NumberCellValue が non-numeric string を拒否する仕様を確認する。
     */
    public function test_number_cell_value_rejects_non_numeric_string(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new NumberCellValue('abc');
    }

    /**
     * DateCellValue が YYYY-MM-DD 形式以外を拒否する仕様を確認する。
     */
    public function test_date_cell_value_rejects_non_iso_format(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DateCellValue('2026/05/01');
    }

    /**
     * DateCellValue が存在しない日付を拒否する仕様を確認する。
     */
    public function test_date_cell_value_rejects_invalid_date(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DateCellValue('2026-02-30');
    }

    /**
     * DateCellValue が有効な日付を保持する仕様を確認する。
     */
    public function test_date_cell_value_keeps_valid_date(): void
    {
        $value = new DateCellValue('2026-05-25');

        $this->assertSame('2026-05-25', $value->value);
    }

    /**
     * BooleanCellValue が boolean を保持する仕様を確認する。
     */
    public function test_boolean_cell_value_keeps_boolean(): void
    {
        $this->assertTrue((new BooleanCellValue(true))->value);
        $this->assertFalse((new BooleanCellValue(false))->value);
    }

    /**
     * SelectCellValue が CustomColumnOptionUuid を保持する仕様を確認する。
     */
    public function test_select_cell_value_keeps_option_uuid(): void
    {
        $uuid = new CustomColumnOptionUuid('00000000-0000-0000-0000-000000000001');
        $value = new SelectCellValue($uuid);

        $this->assertSame('00000000-0000-0000-0000-000000000001', $value->optionUuid->getValue());
    }
}
