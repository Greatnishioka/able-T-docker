<?php

namespace App\Domain\Dashboards\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\Dashboards\ValueObject\DashboardMemberRole;
use App\Domain\Dashboards\ValueObject\DashboardMemberUserUuid;

final readonly class DashboardMemberEntity implements Entity
{
    public function __construct(
        public DashboardMemberUserUuid $userUuid,
        public DashboardMemberRole $role,
    ) {}
}
