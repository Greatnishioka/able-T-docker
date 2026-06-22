<?php

namespace App\Domain\CustomTables\ValueObject\SearchValues;

final readonly class TextSearchValue
{
    /**
     * text search value を保持する。
     */
    public function __construct(public string $value) {}
}
