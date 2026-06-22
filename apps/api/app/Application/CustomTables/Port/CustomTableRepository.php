<?php

namespace App\Application\CustomTables\Port;

use App\Application\CustomTables\Dto\CreateCustomColumnInputDto;
use App\Application\CustomTables\Dto\CreateCustomTableInputDto;
use App\Application\CustomTables\Dto\CustomCellValueInputDto;
use App\Application\CustomTables\Dto\CustomCellValuesInputDto;
use App\Application\CustomTables\Dto\SearchCustomRowsInputDto;
use App\Application\CustomTables\Dto\UpdateCustomColumnInputDto;
use App\Application\CustomTables\Dto\UpdateCustomTableInputDto;
use App\Application\CustomTables\Dto\UpsertCustomTableMemberInputDto;
use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Domain\CustomTables\Entity\CustomColumnTypeEntity;
use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Domain\CustomTables\Entity\CustomRowSearchResultEntity;
use App\Domain\CustomTables\Entity\CustomTableEntity;
use App\Domain\CustomTables\Entity\CustomTableMemberEntity;
use App\Domain\CustomTables\Entity\CustomTableOverviewEntity;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use App\Domain\CustomTables\ValueObject\CustomTableMemberUserUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUserId;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

interface CustomTableRepository
{
    /**
     * @return list<CustomTableOverviewEntity>
     */
    public function listTables(CustomTableUserId $userId): array;

    public function createTable(CustomTableUserId $userId, CreateCustomTableInputDto $input): CustomTableEntity;

    public function getTable(CustomTableUserId $userId, CustomTableUuid $tableUuid): CustomTableEntity;

    public function updateTable(CustomTableUserId $userId, CustomTableUuid $tableUuid, UpdateCustomTableInputDto $input): CustomTableEntity;

    public function deleteTable(CustomTableUserId $userId, CustomTableUuid $tableUuid): void;

    /**
     * @return list<CustomTableMemberEntity>
     */
    public function listMembers(CustomTableUserId $userId, CustomTableUuid $tableUuid): array;

    public function upsertMember(CustomTableUserId $userId, CustomTableUuid $tableUuid, UpsertCustomTableMemberInputDto $input): CustomTableMemberEntity;

    public function deleteMember(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomTableMemberUserUuid $memberUserUuid): void;

    /**
     * @return list<CustomColumnEntity>
     */
    public function listColumns(CustomTableUserId $userId, CustomTableUuid $tableUuid): array;

    public function createColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CreateCustomColumnInputDto $input): CustomColumnEntity;

    public function getColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid): CustomColumnEntity;

    public function updateColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid, UpdateCustomColumnInputDto $input): CustomColumnEntity;

    public function deleteColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid): void;

    /**
     * @return list<CustomRowEntity>
     */
    public function listRows(CustomTableUserId $userId, CustomTableUuid $tableUuid): array;

    public function searchRows(CustomTableUserId $userId, CustomTableUuid $tableUuid, SearchCustomRowsInputDto $input): CustomRowSearchResultEntity;

    public function createRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomCellValuesInputDto $input): CustomRowEntity;

    public function getRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid): CustomRowEntity;

    public function updateRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid, CustomCellValuesInputDto $input): CustomRowEntity;

    public function updateCell(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid, CustomColumnUuid $columnUuid, CustomCellValueInputDto $input): void;

    public function deleteRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid): void;

    /**
     * @return list<CustomColumnTypeEntity>
     */
    public function columnTypes(): array;
}
