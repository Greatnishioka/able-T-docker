<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Dto\CustomCellValuesInputDto;
use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class CreateCustomRowUseCase
{
    /**
     * create row の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 指定 custom table に row を追加する。
     */
    public function __invoke(CustomTableUuid $tableUuid, CustomCellValuesInputDto $input): CustomRowEntity
    {
        return $this->repository->createRow($this->userProvider->currentUserId(), $tableUuid, $input);
    }
}
