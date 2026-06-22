<?php

namespace App\Domain\CustomTables\ValueObject\Cell;

use App\Domain\CustomTables\ValueObject\CustomColumnOptionUuid;

final readonly class SelectCellValue implements CustomCellValue
{
    /**
     * 選択された option を識別する UUID を cell value として保持する。
     * option が column に所属するかどうかは Infrastructure 側で検証する。
     */
    public function __construct(public CustomColumnOptionUuid $optionUuid) {}
}
