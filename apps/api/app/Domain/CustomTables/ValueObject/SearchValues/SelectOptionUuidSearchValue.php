<?php

namespace App\Domain\CustomTables\ValueObject\SearchValues;

use App\Domain\CustomTables\ValueObject\CustomColumnOptionUuid;

final readonly class SelectOptionUuidSearchValue
{
    /**
     * select option UUID search value を保持する。
     */
    public function __construct(public CustomColumnOptionUuid $optionUuid) {}
}
