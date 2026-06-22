<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Dto\UpdateCustomTableInputDto;
use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomTableEntity;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class UpdateCustomTableUseCase
{
    /**
     * update table の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 認証済み user が所有する custom table を更新する。
     */
    public function __invoke(CustomTableUuid $tableUuid, UpdateCustomTableInputDto $input): CustomTableEntity
    {
        return $this->repository->updateTable($this->userProvider->currentUserId(), $tableUuid, $input);
    }
}
