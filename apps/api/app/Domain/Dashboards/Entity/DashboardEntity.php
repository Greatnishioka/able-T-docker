<?php

namespace App\Domain\Dashboards\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\Dashboards\ValueObject\DashboardMemberRole;
use App\Domain\Dashboards\ValueObject\DashboardOwner;
use App\Domain\Dashboards\ValueObject\DashboardShareToken;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Domain\Dashboards\ValueObject\DashboardVisibility;

final readonly class DashboardEntity implements Entity
{
    /**
     * Dashboard の identity と属性を保持する。dashboardUuid が identity を表す。
     * role は閲覧中 user の権限、owner は dashboard 所有者。
     */
    public function __construct(
        public DashboardUuid $dashboardUuid,
        public ?string $name,
        public ?string $description,
        public DashboardVisibility $visibility,
        public DashboardMemberRole $role,
        public ?DashboardOwner $owner,
        public ?DashboardShareToken $shareToken,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}
}
