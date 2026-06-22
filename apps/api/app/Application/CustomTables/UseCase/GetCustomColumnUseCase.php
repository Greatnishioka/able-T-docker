<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class GetCustomColumnUseCase
{
    /**
     * get column の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 指定 custom table 配下の column を取得する。
     */
    public function __invoke(CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid): CustomColumnEntity
    {
        return $this->repository->getColumn($this->userProvider->currentUserId(), $tableUuid, $columnUuid);
    }
}
