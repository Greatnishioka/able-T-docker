<?php

namespace App\Domain\CustomTables\Service;

use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use App\Domain\CustomTables\ValueObject\SearchOperatorCode;

final class SearchOperatorCompatibility
{
    /**
     * column type が検索 operator を受け付けるかを判定する。
     */
    public function allows(ColumnTypeCode $columnType, SearchOperatorCode $operator): bool
    {
        return in_array($operator, $this->operatorsFor($columnType), true);
    }

    /**
     * @return list<SearchOperatorCode>
     */
    public function operatorsFor(ColumnTypeCode $columnType): array
    {
        return match ($columnType->getValue()) {
            'text' => [
                SearchOperatorCode::EQUALS,
                SearchOperatorCode::CONTAINS,
                SearchOperatorCode::STARTS_WITH,
                SearchOperatorCode::IS_EMPTY,
                SearchOperatorCode::IS_NOT_EMPTY,
            ],
            'number' => [
                SearchOperatorCode::EQUALS,
                SearchOperatorCode::GREATER_THAN,
                SearchOperatorCode::GREATER_THAN_OR_EQUAL,
                SearchOperatorCode::LESS_THAN,
                SearchOperatorCode::LESS_THAN_OR_EQUAL,
                SearchOperatorCode::BETWEEN,
                SearchOperatorCode::IS_EMPTY,
                SearchOperatorCode::IS_NOT_EMPTY,
            ],
            'boolean' => [
                SearchOperatorCode::IS_TRUE,
                SearchOperatorCode::IS_FALSE,
                SearchOperatorCode::IS_EMPTY,
                SearchOperatorCode::IS_NOT_EMPTY,
            ],
            'date' => [
                SearchOperatorCode::EQUALS,
                SearchOperatorCode::BEFORE,
                SearchOperatorCode::AFTER,
                SearchOperatorCode::BETWEEN,
                SearchOperatorCode::IS_EMPTY,
                SearchOperatorCode::IS_NOT_EMPTY,
            ],
            'select' => [
                SearchOperatorCode::EQUALS,
                SearchOperatorCode::IN,
                SearchOperatorCode::IS_EMPTY,
                SearchOperatorCode::IS_NOT_EMPTY,
            ],
            default => [],
        };
    }
}
