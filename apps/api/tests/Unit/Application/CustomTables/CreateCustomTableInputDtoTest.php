<?php

namespace Tests\Unit\Application\CustomTables;

use App\Application\CustomTables\Dto\CreateCustomTableInputDto;
use PHPUnit\Framework\TestCase;

final class CreateCustomTableInputDtoTest extends TestCase
{
    /**
     * name と description を Port に渡せる形へ整形する仕様を確認する。
     */
    public function test_from_validated_keeps_name_and_description(): void
    {
        $input = CreateCustomTableInputDto::fromValidated([
            'name' => 'Sales',
            'description' => 'deals by account',
        ]);

        $this->assertSame('Sales', $input->name);
        $this->assertSame('deals by account', $input->description);
    }

    /**
     * description が未指定の場合に null として保持する仕様を確認する。
     */
    public function test_from_validated_treats_missing_description_as_null(): void
    {
        $input = CreateCustomTableInputDto::fromValidated(['name' => 'Sales']);

        $this->assertNull($input->description);
    }
}
