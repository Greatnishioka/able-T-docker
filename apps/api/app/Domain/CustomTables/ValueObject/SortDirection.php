<?php

namespace App\Domain\CustomTables\ValueObject;

enum SortDirection: string
{
    case ASC = 'asc';
    case DESC = 'desc';

    /**
     * sort direction の文字列表現を返す。
     */
    public function getValue(): string
    {
        return $this->value;
    }
}
