<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Dto\UpdateWidgetInputDto;
use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\Entity\WidgetEntity;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Domain\Dashboards\ValueObject\WidgetUuid;

final class UpdateWidgetUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly CurrentDashboardUserRepository $userProvider,
    ) {}

    /**
     * widget の定義を更新する。owner / editor のみ。
     */
    public function __invoke(DashboardUuid $dashboardUuid, WidgetUuid $widgetUuid, UpdateWidgetInputDto $input): WidgetEntity
    {
        return $this->repository->updateWidget($this->userProvider->currentUserId(), $dashboardUuid, $widgetUuid, $input);
    }
}
