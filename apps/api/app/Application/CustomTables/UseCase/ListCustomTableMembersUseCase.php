<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomTableMemberEntity;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class ListCustomTableMembersUseCase
{
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * @return list<CustomTableMemberEntity>
     */
    public function __invoke(CustomTableUuid $tableUuid): array
    {
        return $this->repository->listMembers($this->userProvider->currentUserId(), $tableUuid);
    }
}
