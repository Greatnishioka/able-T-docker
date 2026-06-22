<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class DeleteCustomColumnUseCase
{
    /**
     * delete column の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 指定 custom table 配下の column を削除する。
     */
    public function __invoke(CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid): void
    {
        $this->repository->deleteColumn($this->userProvider->currentUserId(), $tableUuid, $columnUuid);
    }
}
