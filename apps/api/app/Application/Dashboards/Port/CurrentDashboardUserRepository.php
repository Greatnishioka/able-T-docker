<?php

namespace App\Application\Dashboards\Port;

use App\Domain\Dashboards\ValueObject\DashboardUserId;

interface CurrentDashboardUserRepository
{
    public function currentUserId(): DashboardUserId;
}
