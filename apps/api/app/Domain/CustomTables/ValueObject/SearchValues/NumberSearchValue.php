<?php

namespace App\Domain\CustomTables\ValueObject\SearchValues;

final readonly class NumberSearchValue
{
    /**
     * number search value を保持する。
     */
    public function __construct(public float $value) {}
}
