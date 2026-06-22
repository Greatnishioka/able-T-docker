<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Dto\UpdateCustomColumnInputDto;
use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class UpdateCustomColumnUseCase
{
    /**
     * update column の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 指定 custom table 配下の column を更新する。
     */
    public function __invoke(CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid, UpdateCustomColumnInputDto $input): CustomColumnEntity
    {
        return $this->repository->updateColumn($this->userProvider->currentUserId(), $tableUuid, $columnUuid, $input);
    }
}
