<?php

namespace App\Domain\CustomTables\ValueObject;

enum EmptySortPosition: string
{
    case FIRST = 'first';
    case LAST = 'last';

    /**
     * 空セル sort 位置の文字列表現を返す。
     */
    public function getValue(): string
    {
        return $this->value;
    }
}
