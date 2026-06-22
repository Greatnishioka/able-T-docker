<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class ListCustomColumnsUseCase
{
    /**
     * list columns の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 指定 custom table 配下の column 一覧を返す。
     *
     * @return list<CustomColumnEntity>
     */
    public function __invoke(CustomTableUuid $tableUuid): array
    {
        return $this->repository->listColumns($this->userProvider->currentUserId(), $tableUuid);
    }
}
