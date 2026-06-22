<?php

namespace App\Domain\CustomTables\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\CustomTables\ValueObject\CustomTableMemberRole;
use App\Domain\CustomTables\ValueObject\CustomTableMemberUserUuid;

final readonly class CustomTableMemberEntity implements Entity
{
    public function __construct(
        public CustomTableMemberUserUuid $userUuid,
        public CustomTableMemberRole $role,
    ) {}
}
