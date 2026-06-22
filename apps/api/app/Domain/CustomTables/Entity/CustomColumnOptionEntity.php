<?php

namespace App\Domain\CustomTables\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionUuid;

final readonly class CustomColumnOptionEntity implements Entity
{
    /**
     * Custom column option の identity と属性を保持する。optionUuid が identity を表す。
     */
    public function __construct(
        public CustomColumnOptionUuid $optionUuid,
        public string $label,
        public string $value,
        public int $sortOrder,
    ) {}
}
