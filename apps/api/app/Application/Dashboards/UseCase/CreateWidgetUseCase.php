<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Dto\CreateWidgetInputDto;
use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\Entity\WidgetEntity;
use App\Domain\Dashboards\ValueObject\DashboardUuid;

final class CreateWidgetUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly CurrentDashboardUserRepository $userProvider,
    ) {}

    /**
     * dashboard に widget を作成する。owner / editor のみ。
     */
    public function __invoke(DashboardUuid $dashboardUuid, CreateWidgetInputDto $input): WidgetEntity
    {
        return $this->repository->createWidget($this->userProvider->currentUserId(), $dashboardUuid, $input);
    }
}
