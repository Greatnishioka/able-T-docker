<?php

namespace App\Domain\CustomTables\ValueObject\SearchCondition;

use App\Domain\CustomTables\ValueObject\CustomColumnId;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionId;
use App\Domain\CustomTables\ValueObject\SearchValues\SelectOptionUuidSearchValue;

final readonly class SelectEqualsCondition implements CustomRowSearchCondition
{
    /**
     * select equals 条件を保持する。
     */
    public function __construct(
        public CustomColumnId $columnId,
        public SelectOptionUuidSearchValue $optionUuid,
        public CustomColumnOptionId $optionId,
    ) {}

    /**
     * 検索対象 column id を返す。
     */
    public function columnId(): CustomColumnId
    {
        return $this->columnId;
    }
}
