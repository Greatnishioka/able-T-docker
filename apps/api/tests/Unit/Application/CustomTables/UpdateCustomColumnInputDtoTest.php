<?php

namespace Tests\Unit\Application\CustomTables;

use App\Application\CustomTables\Dto\UpdateCustomColumnInputDto;
use App\Domain\CustomTables\Exception\CustomTableValidationException;
use PHPUnit\Framework\TestCase;

final class UpdateCustomColumnInputDtoTest extends TestCase
{
    /**
     * 空入力の場合に全 field が未指定状態になる仕様を確認する。
     * PATCH リクエストで現状維持する regression を検知する。
     */
    public function test_from_validated_treats_empty_input_as_all_missing(): void
    {
        $input = UpdateCustomColumnInputDto::fromValidated([]);

        $this->assertNull($input->name);
        $this->assertNull($input->type);
        $this->assertFalse($input->defaultValueProvided);
        $this->assertNull($input->defaultValue);
        $this->assertNull($input->sortOrder);
        $this->assertNull($input->isRequired);
        $this->assertNull($input->options);
    }

    /**
     * default_value が null 明示指定の場合 provided=true / value=null になる仕様を確認する。
     */
    public function test_from_validated_marks_explicit_null_default_value_as_provided(): void
    {
        $input = UpdateCustomColumnInputDto::fromValidated(['default_value' => null]);

        $this->assertTrue($input->defaultValueProvided);
        $this->assertNull($input->defaultValue);
    }

    /**
     * options が空配列指定の場合 list として保持し、未指定 null と区別する仕様を確認する。
     * options 全削除と現状維持を区別する regression を検知する。
     */
    public function test_from_validated_distinguishes_empty_options_from_missing(): void
    {
        $providedEmpty = UpdateCustomColumnInputDto::fromValidated(['options' => []]);
        $missing = UpdateCustomColumnInputDto::fromValidated([]);

        $this->assertSame([], $providedEmpty->options);
        $this->assertNull($missing->options);
    }

    /**
     * options 配列を CustomColumnOptionInputDto list に正規化する仕様を確認する。
     */
    public function test_from_validated_normalizes_options_to_input_objects(): void
    {
        $input = UpdateCustomColumnInputDto::fromValidated([
            'options' => [
                ['label' => 'A', 'value' => 'a'],
            ],
        ]);

        $this->assertNotNull($input->options);
        $this->assertCount(1, $input->options);
        $this->assertSame('A', $input->options[0]->label);
    }

    /**
     * 未知の column type code を CustomTableValidationException に変換する仕様を確認する。
     */
    public function test_from_validated_rejects_unknown_column_type(): void
    {
        try {
            UpdateCustomColumnInputDto::fromValidated(['type' => 'unknown']);
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('type', $e->field);
        }
    }
}
