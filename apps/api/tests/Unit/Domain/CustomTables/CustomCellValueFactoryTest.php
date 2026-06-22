<?php

namespace Tests\Unit\Domain\CustomTables;

use App\Domain\CustomTables\Exception\CustomTableValidationException;
use App\Domain\CustomTables\Service\CustomCellValueFactory;
use App\Domain\CustomTables\ValueObject\Cell\BooleanCellValue;
use App\Domain\CustomTables\ValueObject\Cell\DateCellValue;
use App\Domain\CustomTables\ValueObject\Cell\NumberCellValue;
use App\Domain\CustomTables\ValueObject\Cell\SelectCellValue;
use App\Domain\CustomTables\ValueObject\Cell\TextCellValue;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use PHPUnit\Framework\TestCase;

final class CustomCellValueFactoryTest extends TestCase
{
    private const COLUMN_UUID = '00000000-0000-0000-0000-000000000001';

    /**
     * raw が null の場合に column type に関わらず null を返す仕様を確認する。
     * cell clear のセマンティクスを Domain で保持する regression を検知する。
     */
    public function test_from_raw_returns_null_for_null_value(): void
    {
        $factory = new CustomCellValueFactory;

        foreach (['text', 'number', 'boolean', 'date', 'select'] as $type) {
            $this->assertNull($factory->fromRaw(new ColumnTypeCode($type), self::COLUMN_UUID, null));
        }
    }

    /**
     * text column の raw 空文字を null に正規化する仕様を確認する。
     * text 列で空文字 = cell clear の従来挙動を保持する regression を検知する。
     */
    public function test_from_raw_returns_null_for_empty_string_in_text_column(): void
    {
        $factory = new CustomCellValueFactory;

        $this->assertNull($factory->fromRaw(new ColumnTypeCode('text'), self::COLUMN_UUID, ''));
    }

    /**
     * text column で非 string を CustomTableValidationException に変換する仕様を確認する。
     */
    public function test_from_raw_rejects_non_string_text_value(): void
    {
        $factory = new CustomCellValueFactory;

        try {
            $factory->fromRaw(new ColumnTypeCode('text'), self::COLUMN_UUID, 42);
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('values.'.self::COLUMN_UUID, $e->field);
        }
    }

    /**
     * number column の int / float / numeric string を NumberCellValue に変換する仕様を確認する。
     */
    public function test_from_raw_creates_number_cell_value_for_numeric_input(): void
    {
        $factory = new CustomCellValueFactory;
        $type = new ColumnTypeCode('number');

        $int = $factory->fromRaw($type, self::COLUMN_UUID, 42);
        $float = $factory->fromRaw($type, self::COLUMN_UUID, 1.5);
        $numericString = $factory->fromRaw($type, self::COLUMN_UUID, '100');

        $this->assertInstanceOf(NumberCellValue::class, $int);
        $this->assertSame('42', $int->value);
        $this->assertInstanceOf(NumberCellValue::class, $float);
        $this->assertSame('1.5', $float->value);
        $this->assertInstanceOf(NumberCellValue::class, $numericString);
        $this->assertSame('100', $numericString->value);
    }

    /**
     * number column で non-numeric string を Domain validation 例外に変換する仕様を確認する。
     */
    public function test_from_raw_rejects_non_numeric_value(): void
    {
        $factory = new CustomCellValueFactory;

        try {
            $factory->fromRaw(new ColumnTypeCode('number'), self::COLUMN_UUID, 'abc');
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('values.'.self::COLUMN_UUID, $e->field);
        }
    }

    /**
     * boolean column の非 boolean を Domain validation 例外に変換する仕様を確認する。
     */
    public function test_from_raw_rejects_non_boolean_for_boolean_column(): void
    {
        $factory = new CustomCellValueFactory;

        try {
            $factory->fromRaw(new ColumnTypeCode('boolean'), self::COLUMN_UUID, 'false');
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('values.'.self::COLUMN_UUID, $e->field);
        }
    }

    /**
     * boolean column の boolean を BooleanCellValue に変換する仕様を確認する。
     */
    public function test_from_raw_creates_boolean_cell_value(): void
    {
        $factory = new CustomCellValueFactory;
        $value = $factory->fromRaw(new ColumnTypeCode('boolean'), self::COLUMN_UUID, true);

        $this->assertInstanceOf(BooleanCellValue::class, $value);
        $this->assertTrue($value->value);
    }

    /**
     * date column の YYYY-MM-DD を DateCellValue に変換する仕様を確認する。
     */
    public function test_from_raw_creates_date_cell_value(): void
    {
        $factory = new CustomCellValueFactory;
        $value = $factory->fromRaw(new ColumnTypeCode('date'), self::COLUMN_UUID, '2026-05-25');

        $this->assertInstanceOf(DateCellValue::class, $value);
        $this->assertSame('2026-05-25', $value->value);
    }

    /**
     * date column の不正 format を cellValueMustUseDateFormat 例外に変換する仕様を確認する。
     */
    public function test_from_raw_rejects_invalid_date_format(): void
    {
        $factory = new CustomCellValueFactory;

        try {
            $factory->fromRaw(new ColumnTypeCode('date'), self::COLUMN_UUID, '2026/05/01');
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('values.'.self::COLUMN_UUID, $e->field);
            $this->assertSame('Date values must use YYYY-MM-DD.', $e->getMessage());
        }
    }

    /**
     * date column の存在しない日付を cellValueMustBeValidDate 例外に変換する仕様を確認する。
     */
    public function test_from_raw_rejects_invalid_date_value(): void
    {
        $factory = new CustomCellValueFactory;

        try {
            $factory->fromRaw(new ColumnTypeCode('date'), self::COLUMN_UUID, '2026-02-30');
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('Date values must be valid dates.', $e->getMessage());
        }
    }

    /**
     * select column の valid UUID 文字列を SelectCellValue に変換する仕様を確認する。
     */
    public function test_from_raw_creates_select_cell_value(): void
    {
        $factory = new CustomCellValueFactory;
        $value = $factory->fromRaw(
            new ColumnTypeCode('select'),
            self::COLUMN_UUID,
            '00000000-0000-0000-0000-000000000002',
        );

        $this->assertInstanceOf(SelectCellValue::class, $value);
        $this->assertSame('00000000-0000-0000-0000-000000000002', $value->optionUuid->getValue());
    }

    /**
     * select column で非 UUID 文字列を cellValueMustBeOptionUuid 例外に変換する仕様を確認する。
     */
    public function test_from_raw_rejects_non_uuid_select_value(): void
    {
        $factory = new CustomCellValueFactory;

        try {
            $factory->fromRaw(new ColumnTypeCode('select'), self::COLUMN_UUID, 'not-uuid');
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('Select values must be option UUIDs.', $e->getMessage());
        }
    }

    /**
     * text column の非空 string を TextCellValue に変換する仕様を確認する。
     */
    public function test_from_raw_creates_text_cell_value(): void
    {
        $factory = new CustomCellValueFactory;
        $value = $factory->fromRaw(new ColumnTypeCode('text'), self::COLUMN_UUID, 'hello');

        $this->assertInstanceOf(TextCellValue::class, $value);
        $this->assertSame('hello', $value->value);
    }
}
