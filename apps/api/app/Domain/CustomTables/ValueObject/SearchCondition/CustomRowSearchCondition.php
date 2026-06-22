<?php

namespace App\Domain\CustomTables\ValueObject\SearchCondition;

use App\Domain\CustomTables\ValueObject\CustomColumnId;

interface CustomRowSearchCondition
{
    /**
     * 検索対象 column id を返す。
     */
    public function columnId(): CustomColumnId;
}
