<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\Entity\DashboardEntity;
use App\Domain\Dashboards\ValueObject\DashboardUuid;

final class GetDashboardUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly CurrentDashboardUserRepository $userProvider,
    ) {}

    /**
     * 指定 dashboard を取得する。アクセス権がない場合は例外。
     */
    public function __invoke(DashboardUuid $dashboardUuid): DashboardEntity
    {
        return $this->repository->getDashboard($this->userProvider->currentUserId(), $dashboardUuid);
    }
}
