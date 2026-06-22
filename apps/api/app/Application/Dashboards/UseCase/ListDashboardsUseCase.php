<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\Entity\DashboardOverviewEntity;

final class ListDashboardsUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly CurrentDashboardUserRepository $userProvider,
    ) {}

    /**
     * 認証済み user がメンバーとなっている全 dashboard のサマリを返す。
     *
     * @return list<DashboardOverviewEntity>
     */
    public function __invoke(): array
    {
        return $this->repository->listDashboards($this->userProvider->currentUserId());
    }
}
