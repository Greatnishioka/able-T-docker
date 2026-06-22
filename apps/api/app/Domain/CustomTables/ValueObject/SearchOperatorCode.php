<?php

namespace App\Domain\CustomTables\ValueObject;

enum SearchOperatorCode: string
{
    case EQUALS = 'equals';
    case CONTAINS = 'contains';
    case STARTS_WITH = 'starts_with';
    case GREATER_THAN = 'greater_than';
    case GREATER_THAN_OR_EQUAL = 'greater_than_or_equal';
    case LESS_THAN = 'less_than';
    case LESS_THAN_OR_EQUAL = 'less_than_or_equal';
    case BETWEEN = 'between';
    case IS_TRUE = 'is_true';
    case IS_FALSE = 'is_false';
    case IS_EMPTY = 'is_empty';
    case IS_NOT_EMPTY = 'is_not_empty';
    case BEFORE = 'before';
    case AFTER = 'after';
    case IN = 'in';

    /**
     * operator code の文字列表現を返す。
     */
    public function getValue(): string
    {
        return $this->value;
    }
}
