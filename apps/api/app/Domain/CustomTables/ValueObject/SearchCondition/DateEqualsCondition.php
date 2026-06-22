<?php

namespace App\Domain\CustomTables\ValueObject\SearchCondition;

use App\Domain\CustomTables\ValueObject\CustomColumnId;
use App\Domain\CustomTables\ValueObject\SearchValues\DateSearchValue;

final readonly class DateEqualsCondition implements CustomRowSearchCondition
{
    /**
     * date equals 条件を保持する。
     */
    public function __construct(public CustomColumnId $columnId, public DateSearchValue $value) {}

    /**
     * 検索対象 column id を返す。
     */
    public function columnId(): CustomColumnId
    {
        return $this->columnId;
    }
}
