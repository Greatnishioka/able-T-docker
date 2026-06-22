<?php

namespace Tests\Unit\Application\CustomTables;

use App\Application\CustomTables\Dto\CreateCustomColumnInputDto;
use App\Domain\CustomTables\Exception\CustomTableValidationException;
use PHPUnit\Framework\TestCase;

final class CreateCustomColumnInputDtoTest extends TestCase
{
    /**
     * 必須項目を保持し、options が未指定の場合は空配列にする仕様を確認する。
     */
    public function test_from_validated_keeps_required_fields_and_defaults_options(): void
    {
        $input = CreateCustomColumnInputDto::fromValidated([
            'name' => 'Memo',
            'type' => 'text',
        ]);

        $this->assertSame('Memo', $input->name);
        $this->assertSame('text', $input->type->getValue());
        $this->assertNull($input->defaultValue);
        $this->assertNull($input->sortOrder);
        $this->assertFalse($input->isRequired);
        $this->assertSame([], $input->options);
    }

    /**
     * options を CustomColumnOptionInputDto list に正規化する仕様を確認する。
     * Infrastructure に raw array を渡さない regression を検知する。
     */
    public function test_from_validated_normalizes_options_to_input_objects(): void
    {
        $input = CreateCustomColumnInputDto::fromValidated([
            'name' => 'Stage',
            'type' => 'select',
            'options' => [
                ['label' => 'A', 'value' => 'a', 'sort_order' => 1],
                ['label' => 'B', 'value' => 'b'],
            ],
        ]);

        $this->assertCount(2, $input->options);
        $this->assertSame('A', $input->options[0]->label);
        $this->assertSame(1, $input->options[0]->sortOrder);
        $this->assertSame('B', $input->options[1]->label);
        $this->assertNull($input->options[1]->sortOrder);
    }

    /**
     * 未知の column type code を CustomTableValidationException に変換する仕様を確認する。
     * Application 層から InvalidArgumentException を漏らさない regression を検知する。
     */
    public function test_from_validated_rejects_unknown_column_type(): void
    {
        try {
            CreateCustomColumnInputDto::fromValidated(['name' => 'X', 'type' => 'unknown']);
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('type', $e->field);
        }
    }
}
