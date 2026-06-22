<?php

namespace App\Domain\CustomTables\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final readonly class CustomTableEntity implements Entity
{
    /**
     * Custom table の identity と属性を保持する。tableUuid が identity を表す。
     */
    public function __construct(
        public CustomTableUuid $tableUuid,
        public ?string $name,
        public ?string $description,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}
}
