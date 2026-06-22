<?php

namespace App\Application\CustomTables\Dto;

use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\SearchFilterRawValue;
use App\Domain\CustomTables\ValueObject\SearchOperatorCode;

/**
 * @phpstan-type SearchFilterInputArray array{
 *     column_uuid: string,
 *     operator: string,
 *     value?: array<string, string|int|float>|list<string>|string|int|float|bool|null
 * }
 */
final readonly class SearchCustomRowFilterInputDto
{
    /**
     * row search filter input を保持する。
     */
    public function __construct(
        public CustomColumnUuid $columnUuid,
        public SearchOperatorCode $operator,
        public SearchFilterRawValue $value,
    ) {}

    /**
     * validation 済み filter 配列から input DTO を生成する。
     *
     * @param  SearchFilterInputArray  $filter
     */
    public static function fromValidated(array $filter): self
    {
        return new self(
            columnUuid: new CustomColumnUuid($filter['column_uuid']),
            operator: SearchOperatorCode::from($filter['operator']),
            value: array_key_exists('value', $filter) ? SearchFilterRawValue::provided($filter['value']) : SearchFilterRawValue::missing(),
        );
    }
}
