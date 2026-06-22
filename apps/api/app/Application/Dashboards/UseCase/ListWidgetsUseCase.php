<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\Entity\WidgetEntity;
use App\Domain\Dashboards\ValueObject\DashboardUuid;

final class ListWidgetsUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly CurrentDashboardUserRepository $userProvider,
    ) {}

    /**
     * dashboard の widget 一覧を返す。閲覧可能な member のみ。
     *
     * @return list<WidgetEntity>
     */
    public function __invoke(DashboardUuid $dashboardUuid): array
    {
        return $this->repository->listWidgets($this->userProvider->currentUserId(), $dashboardUuid);
    }
}
