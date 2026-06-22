<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Dto\UpsertDashboardMemberInputDto;
use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\Entity\DashboardMemberEntity;
use App\Domain\Dashboards\ValueObject\DashboardUuid;

final class UpsertDashboardMemberUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly CurrentDashboardUserRepository $userProvider,
    ) {}

    /**
     * dashboard に member を追加、または role を更新する。owner のみ実行可能。
     */
    public function __invoke(DashboardUuid $dashboardUuid, UpsertDashboardMemberInputDto $input): DashboardMemberEntity
    {
        return $this->repository->upsertMember($this->userProvider->currentUserId(), $dashboardUuid, $input);
    }
}
