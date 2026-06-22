<?php

namespace App\Domain\CustomTables\ValueObject\SearchCondition;

use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use App\Domain\CustomTables\ValueObject\CustomColumnId;

final readonly class IsNotEmptyCondition implements CustomRowSearchCondition
{
    /**
     * is_not_empty 条件を保持する。
     */
    public function __construct(public CustomColumnId $columnId, public ColumnTypeCode $columnType) {}

    /**
     * 検索対象 column id を返す。
     */
    public function columnId(): CustomColumnId
    {
        return $this->columnId;
    }
}
