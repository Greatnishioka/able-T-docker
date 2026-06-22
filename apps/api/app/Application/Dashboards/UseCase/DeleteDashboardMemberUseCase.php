<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\ValueObject\DashboardMemberUserUuid;
use App\Domain\Dashboards\ValueObject\DashboardUuid;

final class DeleteDashboardMemberUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly CurrentDashboardUserRepository $userProvider,
    ) {}

    /**
     * dashboard から member を解除する。owner のみ実行可能。
     */
    public function __invoke(DashboardUuid $dashboardUuid, DashboardMemberUserUuid $memberUserUuid): void
    {
        $this->repository->deleteMember($this->userProvider->currentUserId(), $dashboardUuid, $memberUserUuid);
    }
}
