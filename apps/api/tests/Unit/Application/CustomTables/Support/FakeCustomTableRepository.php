<?php

namespace Tests\Unit\Application\CustomTables\Support;

use App\Application\CustomTables\Dto\CreateCustomColumnInputDto;
use App\Application\CustomTables\Dto\CreateCustomTableInputDto;
use App\Application\CustomTables\Dto\CustomCellValueInputDto;
use App\Application\CustomTables\Dto\CustomCellValuesInputDto;
use App\Application\CustomTables\Dto\SearchCustomRowsInputDto;
use App\Application\CustomTables\Dto\UpdateCustomColumnInputDto;
use App\Application\CustomTables\Dto\UpdateCustomTableInputDto;
use App\Application\CustomTables\Dto\UpsertCustomTableMemberInputDto;
use App\Application\CustomTables\Port\CustomTableRepository;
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
use RuntimeException;

/**
 * UseCase unit test 用の CustomTableRepository fake。
 * 各 method はデフォルトで RuntimeException を投げ、test 側で必要な method を anonymous class でオーバーライドして利用する。
 */
class FakeCustomTableRepository implements CustomTableRepository
{
    /**
     * @return list<CustomTableOverviewEntity>
     */
    public function listTables(CustomTableUserId $userId): array
    {
        throw new RuntimeException('listTables not stubbed.');
    }

    public function createTable(CustomTableUserId $userId, CreateCustomTableInputDto $input): CustomTableEntity
    {
        throw new RuntimeException('createTable not stubbed.');
    }

    public function getTable(CustomTableUserId $userId, CustomTableUuid $tableUuid): CustomTableEntity
    {
        throw new RuntimeException('getTable not stubbed.');
    }

    public function updateTable(CustomTableUserId $userId, CustomTableUuid $tableUuid, UpdateCustomTableInputDto $input): CustomTableEntity
    {
        throw new RuntimeException('updateTable not stubbed.');
    }

    public function deleteTable(CustomTableUserId $userId, CustomTableUuid $tableUuid): void
    {
        throw new RuntimeException('deleteTable not stubbed.');
    }

    /**
     * @return list<CustomTableMemberEntity>
     */
    public function listMembers(CustomTableUserId $userId, CustomTableUuid $tableUuid): array
    {
        throw new RuntimeException('listMembers not stubbed.');
    }

    public function upsertMember(CustomTableUserId $userId, CustomTableUuid $tableUuid, UpsertCustomTableMemberInputDto $input): CustomTableMemberEntity
    {
        throw new RuntimeException('upsertMember not stubbed.');
    }

    public function deleteMember(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomTableMemberUserUuid $memberUserUuid): void
    {
        throw new RuntimeException('deleteMember not stubbed.');
    }

    /**
     * @return list<CustomColumnEntity>
     */
    public function listColumns(CustomTableUserId $userId, CustomTableUuid $tableUuid): array
    {
        throw new RuntimeException('listColumns not stubbed.');
    }

    public function createColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CreateCustomColumnInputDto $input): CustomColumnEntity
    {
        throw new RuntimeException('createColumn not stubbed.');
    }

    public function getColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid): CustomColumnEntity
    {
        throw new RuntimeException('getColumn not stubbed.');
    }

    public function updateColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid, UpdateCustomColumnInputDto $input): CustomColumnEntity
    {
        throw new RuntimeException('updateColumn not stubbed.');
    }

    public function deleteColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid): void
    {
        throw new RuntimeException('deleteColumn not stubbed.');
    }

    /**
     * @return list<CustomRowEntity>
     */
    public function listRows(CustomTableUserId $userId, CustomTableUuid $tableUuid): array
    {
        throw new RuntimeException('listRows not stubbed.');
    }

    public function searchRows(CustomTableUserId $userId, CustomTableUuid $tableUuid, SearchCustomRowsInputDto $input): CustomRowSearchResultEntity
    {
        throw new RuntimeException('searchRows not stubbed.');
    }

    public function createRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomCellValuesInputDto $input): CustomRowEntity
    {
        throw new RuntimeException('createRow not stubbed.');
    }

    public function getRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid): CustomRowEntity
    {
        throw new RuntimeException('getRow not stubbed.');
    }

    public function updateRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid, CustomCellValuesInputDto $input): CustomRowEntity
    {
        throw new RuntimeException('updateRow not stubbed.');
    }

    public function updateCell(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid, CustomColumnUuid $columnUuid, CustomCellValueInputDto $input): void
    {
        throw new RuntimeException('updateCell not stubbed.');
    }

    public function deleteRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid): void
    {
        throw new RuntimeException('deleteRow not stubbed.');
    }

    /**
     * @return list<CustomColumnTypeEntity>
     */
    public function columnTypes(): array
    {
        throw new RuntimeException('columnTypes not stubbed.');
    }
}
