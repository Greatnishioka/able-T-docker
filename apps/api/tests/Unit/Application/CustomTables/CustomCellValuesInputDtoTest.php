<?php

namespace Tests\Unit\Application\CustomTables;

use App\Application\CustomTables\Dto\CustomCellValuesInputDto;
use PHPUnit\Framework\TestCase;

final class CustomCellValuesInputDtoTest extends TestCase
{
    /**
     * values 配列をそのまま保持する仕様を確認する。
     */
    public function test_from_validated_keeps_values_array(): void
    {
        $input = CustomCellValuesInputDto::fromValidated([
            'values' => [
                '00000000-0000-0000-0000-000000000001' => 'hello',
                '00000000-0000-0000-0000-000000000002' => 42,
            ],
        ]);

        $this->assertSame(
            [
                '00000000-0000-0000-0000-000000000001' => 'hello',
                '00000000-0000-0000-0000-000000000002' => 42,
            ],
            $input->values,
        );
    }

    /**
     * values 未指定の場合は空配列として扱う仕様を確認する。
     * StoreCustomRowRequest が values を nullable とする regression を検知する。
     */
    public function test_from_validated_treats_missing_values_as_empty(): void
    {
        $input = CustomCellValuesInputDto::fromValidated([]);

        $this->assertSame([], $input->values);
    }
}
