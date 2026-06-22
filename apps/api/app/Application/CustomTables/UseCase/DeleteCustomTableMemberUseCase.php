<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\ValueObject\CustomTableMemberUserUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class DeleteCustomTableMemberUseCase
{
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 指定 table から member を削除する。
     */
    public function __invoke(CustomTableUuid $tableUuid, CustomTableMemberUserUuid $memberUserUuid): void
    {
        $this->repository->deleteMember($this->userProvider->currentUserId(), $tableUuid, $memberUserUuid);
    }
}
