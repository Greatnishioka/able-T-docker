<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\Entity\WidgetResultEntity;
use App\Domain\Dashboards\ValueObject\DashboardUuid;

final class ComputeDashboardUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly CurrentDashboardUserRepository $userProvider,
    ) {}

    /**
     * dashboard の widget をライブ集計した結果を返す。閲覧可能な member のみ。
     *
     * @return list<WidgetResultEntity>
     */
    public function __invoke(DashboardUuid $dashboardUuid): array
    {
        return $this->repository->computeDashboard($this->userProvider->currentUserId(), $dashboardUuid);
    }
}
