<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\Entity\DashboardEntity;
use App\Domain\Dashboards\ValueObject\DashboardShareToken;

final class GetPublicDashboardUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
    ) {}

    /**
     * share_token で公開 dashboard を取得する（未認証）。
     */
    public function __invoke(DashboardShareToken $shareToken): DashboardEntity
    {
        return $this->repository->getPublicDashboard($shareToken);
    }
}
