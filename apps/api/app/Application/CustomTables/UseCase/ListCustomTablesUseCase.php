<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomTableOverviewEntity;

final class ListCustomTablesUseCase
{
    /**
     * list tables の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 認証済み user がメンバーとなっている全 custom table のサマリを返す。
     *
     * @return list<CustomTableOverviewEntity>
     */
    public function __invoke(): array
    {
        return $this->repository->listTables($this->userProvider->currentUserId());
    }
}
