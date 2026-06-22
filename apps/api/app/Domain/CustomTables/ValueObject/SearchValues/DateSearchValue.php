<?php

namespace App\Domain\CustomTables\ValueObject\SearchValues;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class DateSearchValue
{
    /**
     * date search value を保持する。
     */
    public function __construct(public string $value)
    {
        if (! self::isDate($this->value)) {
            throw new InvalidArgumentException('Value must be a valid YYYY-MM-DD date.');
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
