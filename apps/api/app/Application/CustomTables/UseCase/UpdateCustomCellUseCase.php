<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Dto\CustomCellValueInputDto;
use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class UpdateCustomCellUseCase
{
    /**
     * update cell の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 指定 custom row の 1 cell を更新する。
     */
    public function __invoke(
        CustomTableUuid $tableUuid,
        CustomRowUuid $rowUuid,
        CustomColumnUuid $columnUuid,
        CustomCellValueInputDto $input,
    ): void {
        $this->repository->updateCell(
            $this->userProvider->currentUserId(),
            $tableUuid,
            $rowUuid,
            $columnUuid,
            $input,
        );
    }
}
