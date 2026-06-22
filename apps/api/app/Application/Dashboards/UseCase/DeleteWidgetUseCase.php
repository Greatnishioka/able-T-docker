<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Domain\Dashboards\ValueObject\WidgetUuid;

final class DeleteWidgetUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly CurrentDashboardUserRepository $userProvider,
    ) {}

    /**
     * widget を削除する。owner / editor のみ。
     */
    public function __invoke(DashboardUuid $dashboardUuid, WidgetUuid $widgetUuid): void
    {
        $this->repository->deleteWidget($this->userProvider->currentUserId(), $dashboardUuid, $widgetUuid);
    }
}
