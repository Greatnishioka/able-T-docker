<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Dto\CustomCellValuesInputDto;
use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class UpdateCustomRowUseCase
{
    /**
     * update row の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 指定 custom table 配下の row を更新する。
     */
    public function __invoke(CustomTableUuid $tableUuid, CustomRowUuid $rowUuid, CustomCellValuesInputDto $input): CustomRowEntity
    {
        return $this->repository->updateRow($this->userProvider->currentUserId(), $tableUuid, $rowUuid, $input);
    }
}
