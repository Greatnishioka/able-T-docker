<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomTableEntity;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class GetCustomTableUseCase
{
    /**
     * get table の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 認証済み user が所有する custom table を取得する。
     */
    public function __invoke(CustomTableUuid $tableUuid): CustomTableEntity
    {
        return $this->repository->getTable($this->userProvider->currentUserId(), $tableUuid);
    }
}
