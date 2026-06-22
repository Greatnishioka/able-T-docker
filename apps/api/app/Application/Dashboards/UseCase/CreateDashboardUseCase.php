<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Dto\CreateDashboardInputDto;
use App\Application\Dashboards\Port\CurrentDashboardUserRepository;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\Entity\DashboardEntity;

final class CreateDashboardUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
        private readonly CurrentDashboardUserRepository $userProvider,
    ) {}

    /**
     * 認証済み user を owner として dashboard を作成する。
     */
    public function __invoke(CreateDashboardInputDto $input): DashboardEntity
    {
        return $this->repository->createDashboard($this->userProvider->currentUserId(), $input);
    }
}
