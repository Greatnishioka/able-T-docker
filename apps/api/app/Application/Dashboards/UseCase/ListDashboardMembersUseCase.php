<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\Entity\DashboardMemberEntity;
use App\Domain\Dashboards\ValueObject\DashboardUuid;

final class ListDashboardMembersUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly CurrentDashboardUserRepository $userProvider,
    ) {}

    /**
     * dashboard の member 一覧を返す。owner のみ実行可能。
     *
     * @return list<DashboardMemberEntity>
     */
    public function __invoke(DashboardUuid $dashboardUuid): array
    {
        return $this->repository->listMembers($this->userProvider->currentUserId(), $dashboardUuid);
    }
}
