<?php

namespace App\Domain\CustomTables\ValueObject\Cell;

use InvalidArgumentException;

final readonly class NumberCellValue implements CustomCellValue
{
    public string $value;

    /**
     * numeric として解釈可能な値を保持する。DB precision を保つため string 表現で保持する。
     */
    public function __construct(string|int|float $raw)
    {
        if (is_string($raw) && ! is_numeric($raw)) {
            throw new InvalidArgumentException('Number cell value must be numeric.');
        }

        $this->value = (string) $raw;
    }
}
