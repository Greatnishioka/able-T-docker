<?php

namespace App\Domain\CustomTables\ValueObject\SearchCondition;

use App\Domain\CustomTables\ValueObject\CustomColumnId;
use App\Domain\CustomTables\ValueObject\SearchValues\NumberSearchValue;

final readonly class NumberGreaterThanOrEqualCondition implements CustomRowSearchCondition
{
    /**
     * number greater_than_or_equal 条件を保持する。
     */
    public function __construct(public CustomColumnId $columnId, public NumberSearchValue $value) {}

    /**
     * 検索対象 column id を返す。
     */
    public function columnId(): CustomColumnId
    {
        return $this->columnId;
    }
}
