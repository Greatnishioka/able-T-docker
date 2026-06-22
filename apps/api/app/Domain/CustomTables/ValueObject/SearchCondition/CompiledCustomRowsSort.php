<?php

namespace App\Domain\CustomTables\ValueObject\SearchCondition;

use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use App\Domain\CustomTables\ValueObject\CustomColumnId;
use App\Domain\CustomTables\ValueObject\EmptySortPosition;
use App\Domain\CustomTables\ValueObject\SortDirection;

final readonly class CompiledCustomRowsSort
{
    /**
     * compile 済み sort 条件を保持する。
     */
    public function __construct(
        public CustomColumnId $columnId,
        public ColumnTypeCode $columnType,
        public SortDirection $direction,
        public EmptySortPosition $empty,
    ) {}
}
