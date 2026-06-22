<?php

namespace App\Domain\CustomTables\ValueObject\SearchCondition;

use App\Domain\CustomTables\ValueObject\CustomColumnId;
use App\Domain\CustomTables\ValueObject\SearchValues\DateRangeSearchValue;

final readonly class DateBetweenCondition implements CustomRowSearchCondition
{
    /**
     * date between 条件を保持する。
     */
    public function __construct(public CustomColumnId $columnId, public DateRangeSearchValue $value) {}

    /**
     * 検索対象 column id を返す。
     */
    public function columnId(): CustomColumnId
    {
        return $this->columnId;
    }
}
