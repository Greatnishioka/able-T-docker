<?php

namespace App\Application\Dashboards\UseCase;

use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\Entity\WidgetResultEntity;
use App\Domain\Dashboards\ValueObject\DashboardShareToken;

final class ComputePublicDashboardUseCase
{
    public function __construct(
        private readonly DashboardRepository $repository,
    ) {}

    /**
     * share_token で公開 dashboard の widget をライブ集計する（未認証）。
     *
     * @return list<WidgetResultEntity>
     */
    public function __invoke(DashboardShareToken $shareToken): array
    {
        return $this->repository->computePublicDashboard($shareToken);
    }
}
