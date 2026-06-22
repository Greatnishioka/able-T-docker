<?php

namespace App\Domain\CustomTables\Service;

use App\Domain\CustomTables\ValueObject\ColumnTypeCode;

final class ColumnConstraintCompatibility
{
    /**
     * column type が constraint code を受け付けるかを判定する。
     */
    public function allows(ColumnTypeCode $columnType, string $code): bool
    {
        return in_array($code, $this->codesFor($columnType), true);
    }

    /**
     * column type ごとに許可される constraint code の一覧を返す。
     *
     * @return list<string>
     */
    public function codesFor(ColumnTypeCode $columnType): array
    {
        return match ($columnType->getValue()) {
            'number' => ['min', 'max', 'integer', 'decimal'],
            'text' => ['min_length', 'max_length', 'contains', 'regex'],
            'date' => ['before', 'after'],
            'select' => ['in_options'],
            default => [],
        };
    }
}
