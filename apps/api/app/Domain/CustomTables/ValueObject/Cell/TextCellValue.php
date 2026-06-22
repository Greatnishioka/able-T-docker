<?php

namespace App\Domain\CustomTables\ValueObject\Cell;

use InvalidArgumentException;

final readonly class TextCellValue implements CustomCellValue
{
    /**
     * 空文字以外の任意 string を text cell value として保持する。
     */
    public function __construct(public string $value)
    {
        if ($value === '') {
            throw new InvalidArgumentException('Text cell value must not be empty.');
        }
    }
}
