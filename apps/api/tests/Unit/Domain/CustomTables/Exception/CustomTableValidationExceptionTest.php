<?php

namespace Tests\Unit\Domain\CustomTables\Exception;

use App\Domain\CustomTables\Exception\CustomTableValidationException;
use PHPUnit\Framework\TestCase;

final class CustomTableValidationExceptionTest extends TestCase
{
    /**
     * field path と message を保持する仕様を確認する。
     * Http 層が field-based JSON validation response を生成する際の regression を検知する。
     */
    public function test_carries_field_and_message(): void
    {
        $exception = new CustomTableValidationException('filters.0.operator', 'The selected operator is invalid.');

        $this->assertSame('filters.0.operator', $exception->field);
        $this->assertSame('The selected operator is invalid.', $exception->getMessage());
    }

    /**
     * unsupportedSearchOperator factory が field と既定 message を組み立てる仕様を確認する。
     */
    public function test_unsupported_search_operator_factory(): void
    {
        $exception = CustomTableValidationException::unsupportedSearchOperator('filters.2.operator');

        $this->assertSame('filters.2.operator', $exception->field);
        $this->assertSame('The selected operator is invalid for the column type.', $exception->getMessage());
    }

    /**
     * unknownCellColumn factory が columnUuid を field path に埋め込む仕様を確認する。
     */
    public function test_unknown_cell_column_factory_embeds_column_uuid(): void
    {
        $exception = CustomTableValidationException::unknownCellColumn('00000000-0000-0000-0000-000000000abc');

        $this->assertSame('values.00000000-0000-0000-0000-000000000abc', $exception->field);
        $this->assertSame('The selected column is invalid.', $exception->getMessage());
    }

    /**
     * selectColumnRequiresOptions factory が options field を返す仕様を確認する。
     */
    public function test_select_column_requires_options_factory(): void
    {
        $exception = CustomTableValidationException::selectColumnRequiresOptions();

        $this->assertSame('options', $exception->field);
        $this->assertSame('Select columns require at least one option.', $exception->getMessage());
    }

    /**
     * unknownColumnType factory が type field を返す仕様を確認する。
     */
    public function test_unknown_column_type_factory(): void
    {
        $exception = CustomTableValidationException::unknownColumnType();

        $this->assertSame('type', $exception->field);
        $this->assertSame('The selected type is invalid.', $exception->getMessage());
    }
}
