<?php

namespace App\Domain\CustomTables\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\CustomTables\ValueObject\CustomColumnConstraintUuid;

final readonly class CustomColumnConstraintEntity implements Entity
{
    /**
     * Custom column constraint の identity と設定値を保持する。
     *
     * @param  array<string, mixed>|null  $parameters
     */
    public function __construct(
        public CustomColumnConstraintUuid $constraintUuid,
        public string $code,
        public ?array $parameters,
    ) {}
}
