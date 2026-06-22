<?php

namespace App\Domain\CustomTables\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;

final readonly class CustomColumnTypeEntity implements Entity
{
    /**
     * Custom column type の identity と属性を保持する。code が identity を表す。
     */
    public function __construct(
        public ColumnTypeCode $code,
        public string $name,
        public ?string $description,
    ) {}
}
