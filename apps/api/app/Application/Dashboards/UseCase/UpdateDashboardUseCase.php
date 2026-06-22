<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Dto\UpdateDashboardInputDto;
use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\Entity\DashboardEntity;
use App\Domain\Dashboards\ValueObject\DashboardUuid;

final class UpdateDashboardUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly CurrentDashboardUserRepository $userProvider,
    ) {}

    /**
     * dashboard の属性（name / description / visibility）を更新する。
     */
    public function __invoke(DashboardUuid $dashboardUuid, UpdateDashboardInputDto $input): DashboardEntity
    {
        return $this->repository->updateDashboard($this->userProvider->currentUserId(), $dashboardUuid, $input);
    }
}
