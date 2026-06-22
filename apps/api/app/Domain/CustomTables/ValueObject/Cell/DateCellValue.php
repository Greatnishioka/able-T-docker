<?php

namespace App\Domain\CustomTables\ValueObject\Cell;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class DateCellValue implements CustomCellValue
{
    /**
     * YYYY-MM-DD 形式かつ実在日の cell value を保持する。
     */
    public function __construct(public string $value)
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            throw new InvalidArgumentException('Date cell value must use YYYY-MM-DD format.');
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if (! $date instanceof DateTimeImmutable || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Date cell value must be a valid date.');
        }
    }
}
