<?php

namespace App\Application\CustomTables\UseCase;

use App\Application\CustomTables\Dto\SearchCustomRowsInputDto;
use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Domain\CustomTables\Entity\CustomRowSearchResultEntity;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final class SearchCustomRowsUseCase
{
    /**
     * search rows の依存を注入する。
     */
    public function __construct(
        private readonly CustomTableRepository $repository,
        private readonly CurrentCustomTableUserRepository $userProvider,
    ) {}

    /**
     * 指定 custom table 配下の row を filter / sort / pagination 付きで検索する。
     */
    public function __invoke(CustomTableUuid $tableUuid, SearchCustomRowsInputDto $input): CustomRowSearchResultEntity
    {
        return $this->repository->searchRows($this->userProvider->currentUserId(), $tableUuid, $input);
    }
}
