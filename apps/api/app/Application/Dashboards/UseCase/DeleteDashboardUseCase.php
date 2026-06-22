<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\ValueObject\DashboardUuid;

final class DeleteDashboardUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly CurrentDashboardUserRepository $userProvider,
    ) {}

    /**
     * dashboard を削除する。owner のみ実行可能。
     */
    public function __invoke(DashboardUuid $dashboardUuid): void
    {
        $this->repository->deleteDashboard($this->userProvider->currentUserId(), $dashboardUuid);
    }
}
