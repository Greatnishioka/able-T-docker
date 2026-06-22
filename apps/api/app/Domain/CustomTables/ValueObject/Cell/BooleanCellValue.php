<?php

namespace App\Domain\CustomTables\ValueObject\Cell;

final readonly class BooleanCellValue implements CustomCellValue
{
    /**
     * boolean を cell value として保持する。
     */
    public function __construct(public bool $value) {}
}
