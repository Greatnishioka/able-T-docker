<?php

namespace App\Domain\CustomTables\ValueObject\SearchValues;

use InvalidArgumentException;

final readonly class NumberRangeSearchValue
{
    /**
     * number range search value を保持する。
     */
    public function __construct(public float $from, public float $to)
    {
        if ($this->from > $this->to) {
            throw new InvalidArgumentException('From must be less than or equal to to.');
        }
    }
}
