<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class DeleteCustomRowUseCase
{
    /**
     * delete row の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 指定 custom table 配下の row を削除する。
     */
    public function __invoke(CustomTableUuid $tableUuid, CustomRowUuid $rowUuid): void
    {
        $this->repository->deleteRow($this->userProvider->currentUserId(), $tableUuid, $rowUuid);
    }
}
