<?php

namespace App\Domain\CustomTables\ValueObject;

use InvalidArgumentException;

final readonly class ColumnTypeCode
{
    public function __construct(private string $value)
    {
        if (! in_array($value, ['text', 'number', 'boolean', 'date', 'select'], true)) {
            throw new InvalidArgumentException('Invalid column type code.');
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
