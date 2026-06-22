<?php

namespace App\Domain\CustomTables\ValueObject\SearchCondition;

use App\Domain\CustomTables\ValueObject\CustomColumnId;
use App\Domain\CustomTables\ValueObject\SearchValues\TextSearchValue;

final readonly class TextStartsWithCondition implements CustomRowSearchCondition
{
    /**
     * text starts_with 条件を保持する。
     */
    public function __construct(public CustomColumnId $columnId, public TextSearchValue $value) {}

    /**
     * 検索対象 column id を返す。
     */
    public function columnId(): CustomColumnId
    {
        return $this->columnId;
    }
}
