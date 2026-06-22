<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class ListCustomRowsUseCase
{
    /**
     * list rows の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 指定 custom table 配下の row 一覧を返す。
     *
     * @return list<CustomRowEntity>
     */
    public function __invoke(CustomTableUuid $tableUuid): array
    {
        return $this->repository->listRows($this->userProvider->currentUserId(), $tableUuid);
    }
}
