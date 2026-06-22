<?php

namespace App\Domain\CustomTables\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;

final readonly class CustomColumnEntity implements Entity
{
    /**
     * Custom column の identity と属性を保持する。columnUuid が identity を表す。
     *
     * @param  list<CustomColumnOptionEntity>  $options
     * @param  list<CustomColumnConstraintEntity>  $constraints
     */
    public function __construct(
        public CustomColumnUuid $columnUuid,
        public ?string $name,
        public ?ColumnTypeCode $type,
        public ?string $defaultValue,
        public int $sortOrder,
        public bool $isRequired,
        public array $options,
        public array $constraints,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}
}
