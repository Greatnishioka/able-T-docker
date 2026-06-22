<?php

namespace App\Domain\CustomTables\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use App\Domain\CustomTables\ValueObject\CustomRowValues;

final readonly class CustomRowEntity implements Entity
{
    /**
     * Custom row の identity と属性を保持する。rowUuid が identity を表す。
     */
    public function __construct(
        public CustomRowUuid $rowUuid,
        public CustomRowValues $values,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}
}
