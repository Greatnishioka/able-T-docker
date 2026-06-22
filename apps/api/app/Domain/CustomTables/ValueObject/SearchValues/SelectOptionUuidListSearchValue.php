<?php

namespace App\Domain\CustomTables\ValueObject\SearchValues;

use App\Domain\CustomTables\ValueObject\CustomColumnOptionUuid;
use InvalidArgumentException;

final readonly class SelectOptionUuidListSearchValue
{
    /**
     * select option UUID list search value を保持する。
     *
     * @param  list<CustomColumnOptionUuid>  $optionUuids
     */
    public function __construct(public array $optionUuids)
    {
        if ($this->optionUuids === []) {
            throw new InvalidArgumentException('Value must be a non-empty option UUID list.');
        }
    }
}
