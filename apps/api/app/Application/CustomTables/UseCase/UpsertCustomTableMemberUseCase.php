<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Dto\UpsertCustomTableMemberInputDto;
use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomTableMemberEntity;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class UpsertCustomTableMemberUseCase
{
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    public function __invoke(CustomTableUuid $tableUuid, UpsertCustomTableMemberInputDto $input): CustomTableMemberEntity
    {
        return $this->repository->upsertMember($this->userProvider->currentUserId(), $tableUuid, $input);
    }
}
