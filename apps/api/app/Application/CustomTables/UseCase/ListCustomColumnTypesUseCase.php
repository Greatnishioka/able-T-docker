<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomColumnTypeEntity;

final class ListCustomColumnTypesUseCase
{
    /**
     * list column types の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
    ) {}

    /**
     * column type の master data 一覧を返す。
     *
     * @return list<CustomColumnTypeEntity>
     */
    public function __invoke(): array
    {
        return $this->repository->columnTypes();
    }
}
