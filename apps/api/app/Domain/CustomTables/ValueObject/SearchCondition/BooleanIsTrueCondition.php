<?php

namespace App\Domain\CustomTables\ValueObject\SearchCondition;

use App\Domain\CustomTables\ValueObject\CustomColumnId;

final readonly class BooleanIsTrueCondition implements CustomRowSearchCondition
{
    /**
     * boolean is_true 条件を保持する。
     */
    public function __construct(public CustomColumnId $columnId) {}

    /**
     * 検索対象 column id を返す。
     */
    public function columnId(): CustomColumnId
    {
        return $this->columnId;
    }
}
