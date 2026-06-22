<?php

namespace Tests\Unit\Application\CustomTables;

use App\Application\CustomTables\Dto\UpdateCustomTableInputDto;
use PHPUnit\Framework\TestCase;

final class UpdateCustomTableInputDtoTest extends TestCase
{
    /**
     * name 未指定の場合は null として保持し、Infrastructure 側で既存値を維持する仕様を確認する。
     */
    public function test_from_validated_treats_missing_name_as_null(): void
    {
        $input = UpdateCustomTableInputDto::fromValidated([]);

        $this->assertNull($input->name);
    }

    /**
     * name が指定された場合は値を保持する仕様を確認する。
     */
    public function test_from_validated_keeps_provided_name(): void
    {
        $input = UpdateCustomTableInputDto::fromValidated(['name' => 'Updated']);

        $this->assertSame('Updated', $input->name);
    }

    /**
     * description が未指定の場合 descriptionProvided が false である仕様を確認する。
     * 既存 description を維持する regression を検知する。
     */
    public function test_from_validated_marks_missing_description_as_not_provided(): void
    {
        $input = UpdateCustomTableInputDto::fromValidated([]);

        $this->assertFalse($input->descriptionProvided);
        $this->assertNull($input->description);
    }

    /**
     * description に null が明示指定された場合 descriptionProvided が true である仕様を確認する。
     * 明示的に description を null に更新できる regression を検知する。
     */
    public function test_from_validated_marks_explicit_null_description_as_provided(): void
    {
        $input = UpdateCustomTableInputDto::fromValidated(['description' => null]);

        $this->assertTrue($input->descriptionProvided);
        $this->assertNull($input->description);
    }

    /**
     * description に文字列が指定された場合 descriptionProvided が true で値を保持する仕様を確認する。
     */
    public function test_from_validated_marks_string_description_as_provided(): void
    {
        $input = UpdateCustomTableInputDto::fromValidated(['description' => 'new desc']);

        $this->assertTrue($input->descriptionProvided);
        $this->assertSame('new desc', $input->description);
    }
}
