<?php

namespace Tests\Unit\Application\CustomTables;

use App\Application\CustomTables\Dto\SearchCustomRowsInputDto;
use PHPUnit\Framework\TestCase;

final class SearchCustomRowsInputDtoTest extends TestCase
{
    /**
     * SearchCustomRowsInputDto が request validation 後の配列から default 済み DTO を作成する仕様をテストする。
     * filters / sort 未指定と page / per_page default の regression を検知する。
     */
    public function test_from_validated_applies_defaults(): void
    {
        $input = SearchCustomRowsInputDto::fromValidated([]);

        $this->assertSame([], $input->filters);
        $this->assertNull($input->sort);
        $this->assertSame(1, $input->page);
        $this->assertSame(50, $input->perPage);
    }

    /**
     * SearchCustomRowsInputDto が filter と sort を VO に変換する仕様をテストする。
     * Repository port に raw request array を渡さない regression を検知する。
     */
    public function test_from_validated_converts_filters_and_sort_to_input_objects(): void
    {
        $input = SearchCustomRowsInputDto::fromValidated([
            'filters' => [
                [
                    'column_uuid' => '00000000-0000-0000-0000-000000000001',
                    'operator' => 'contains',
                    'value' => 'foo',
                ],
            ],
            'sort' => [
                'column_uuid' => '00000000-0000-0000-0000-000000000002',
            ],
            'page' => 2,
            'per_page' => 10,
        ]);

        $this->assertSame('00000000-0000-0000-0000-000000000001', $input->filters[0]->columnUuid->getValue());
        $this->assertSame('contains', $input->filters[0]->operator->getValue());
        $this->assertTrue($input->filters[0]->value->isProvided());
        $this->assertNotNull($input->sort);
        $this->assertSame('00000000-0000-0000-0000-000000000002', $input->sort->columnUuid->getValue());
        $this->assertSame('asc', $input->sort->direction->getValue());
        $this->assertSame('last', $input->sort->empty->getValue());
        $this->assertSame(2, $input->page);
        $this->assertSame(10, $input->perPage);
    }
}
