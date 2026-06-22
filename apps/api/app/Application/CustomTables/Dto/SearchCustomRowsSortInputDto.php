<?php

namespace App\Application\CustomTables\Dto;

use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\EmptySortPosition;
use App\Domain\CustomTables\ValueObject\SortDirection;

final readonly class SearchCustomRowsSortInputDto
{
    /**
     * row search sort input を保持する。
     */
    public function __construct(
        public CustomColumnUuid $columnUuid,
        public SortDirection $direction,
        public EmptySortPosition $empty,
    ) {}

    /**
     * validation 済み sort 配列から input DTO を生成する。
     *
     * @param  array{
     * column_uuid:string,
     * direction?:string,
     * empty?:string
     * }  $sort
     */
    public static function fromValidated(array $sort): self
    {
        return new self(
            columnUuid: new CustomColumnUuid($sort['column_uuid']),
            direction: SortDirection::from($sort['direction'] ?? 'asc'),
            empty: EmptySortPosition::from($sort['empty'] ?? 'last'),
        );
    }
}
