<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Dto\CreateCustomColumnInputDto;
use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class CreateCustomColumnUseCase
{
    /**
     * create column の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 指定 custom table に column を追加する。
     */
    public function __invoke(CustomTableUuid $tableUuid, CreateCustomColumnInputDto $input): CustomColumnEntity
    {
        return $this->repository->createColumn($this->userProvider->currentUserId(), $tableUuid, $input);
    }
}
