<?php

namespace App\Domain\CustomTables\ValueObject\SearchCondition;

use App\Domain\CustomTables\ValueObject\CustomColumnId;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionId;
use App\Domain\CustomTables\ValueObject\SearchValues\SelectOptionUuidListSearchValue;

final readonly class SelectInCondition implements CustomRowSearchCondition
{
    /**
     * select in 条件を保持する。
     *
     * @param  list<CustomColumnOptionId>  $optionIds
     */
    public function __construct(
        public CustomColumnId $columnId,
        public SelectOptionUuidListSearchValue $optionUuids,
        public array $optionIds,
    ) {}

    /**
     * 検索対象 column id を返す。
     */
    public function columnId(): CustomColumnId
    {
        return $this->columnId;
    }
}
