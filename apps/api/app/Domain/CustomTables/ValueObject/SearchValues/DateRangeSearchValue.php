<?php

namespace App\Domain\CustomTables\ValueObject\SearchValues;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class DateRangeSearchValue
{
    /**
     * date range search value を保持する。
     */
    public function __construct(public string $from, public string $to)
    {
        if (! self::isDate($this->from) || ! self::isDate($this->to)) {
            throw new InvalidArgumentException('Value must contain valid from and to dates.');
        }

        if ($this->from > $this->to) {
            throw new InvalidArgumentException('From must be less than or equal to to.');
        }
    }

    /**
     * YYYY-MM-DD 形式かつ実在日か判定する。
     */
    private static function isDate(string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value;
    }
}
