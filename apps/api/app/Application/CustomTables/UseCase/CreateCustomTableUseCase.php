<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Dto\CreateCustomTableInputDto;
use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomTableEntity;

final class CreateCustomTableUseCase
{
    /**
     * create table の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 認証済み user を owner とする custom table を作成する。
     */
    public function __invoke(CreateCustomTableInputDto $input): CustomTableEntity
    {
        return $this->repository->createTable($this->userProvider->currentUserId(), $input);
    }
}
