<?php

namespace App\Domain\Dashboards\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\Dashboards\ValueObject\DashboardMemberRole;
use App\Domain\Dashboards\ValueObject\DashboardOwner;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Domain\Dashboards\ValueObject\DashboardVisibility;

final readonly class DashboardOverviewEntity implements Entity
{
    /**
     * Dashboard 一覧向けのサマリ read model。identity は dashboardUuid。
     */
    public function __construct(
        public DashboardUuid $dashboardUuid,
        public ?string $name,
        public ?string $description,
        public DashboardVisibility $visibility,
        public DashboardMemberRole $role,
        public ?DashboardOwner $owner,
        public int $memberCount,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}
}
