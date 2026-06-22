<?php

namespace Tests\Unit\Application\CustomTables;

use App\Application\CustomTables\Dto\CustomCellValueInputDto;
use App\Application\CustomTables\Dto\CustomCellValuesInputDto;
use App\Application\CustomTables\Dto\SearchCustomRowsInputDto;
use App\Application\CustomTables\UseCase\CreateCustomRowUseCase;
use App\Application\CustomTables\UseCase\DeleteCustomRowUseCase;
use App\Application\CustomTables\UseCase\GetCustomRowUseCase;
use App\Application\CustomTables\UseCase\ListCustomRowsUseCase;
use App\Application\CustomTables\UseCase\SearchCustomRowsUseCase;
use App\Application\CustomTables\UseCase\UpdateCustomCellUseCase;
use App\Application\CustomTables\UseCase\UpdateCustomRowUseCase;
use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Domain\CustomTables\Entity\CustomRowSearchResultEntity;
use App\Domain\CustomTables\Entity\PaginationEntity;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use App\Domain\CustomTables\ValueObject\CustomRowValues;
use App\Domain\CustomTables\ValueObject\CustomTableUserId;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Application\CustomTables\Support\FakeCurrentCustomTableUserRepository;
use Tests\Unit\Application\CustomTables\Support\FakeCustomTableRepository;

final class RowUseCaseTest extends TestCase
{
    /**
     * ListCustomRowsUseCase が tableUuid と user id を repository に渡す仕様を確認する。
     */
    public function test_list_rows_use_case_delegates_to_repository(): void
    {
        $repository = new class extends FakeCustomTableRepository
        {
            public function listRows(CustomTableUserId $userId, CustomTableUuid $tableUuid): array
            {
                return [];
            }
        };

        $useCase = new ListCustomRowsUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        $result = ($useCase)(new CustomTableUuid('00000000-0000-0000-0000-000000000001'));

        $this->assertSame([], $result);
    }

    /**
     * SearchCustomRowsUseCase が search input を repository に渡す仕様を確認する。
     */
    public function test_search_use_case_delegates_to_repository(): void
    {
        $expected = new CustomRowSearchResultEntity(
            rows: [],
            pagination: new PaginationEntity(currentPage: 1, perPage: 50, total: 0, lastPage: 1),
        );

        $repository = new class($expected) extends FakeCustomTableRepository
        {
            public ?SearchCustomRowsInputDto $receivedInput = null;

            public function __construct(private readonly CustomRowSearchResultEntity $expected) {}

            public function searchRows(CustomTableUserId $userId, CustomTableUuid $tableUuid, SearchCustomRowsInputDto $input): CustomRowSearchResultEntity
            {
                $this->receivedInput = $input;

                return $this->expected;
            }
        };

        $useCase = new SearchCustomRowsUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        $input = SearchCustomRowsInputDto::fromValidated([]);

        $result = ($useCase)(new CustomTableUuid('00000000-0000-0000-0000-000000000001'), $input);

        $this->assertSame($expected, $result);
        $this->assertSame($input, $repository->receivedInput);
    }

    /**
     * CreateCustomRowUseCase が input を repository に渡す仕様を確認する。
     */
    public function test_create_row_use_case_delegates_to_repository(): void
    {
        $expected = new CustomRowEntity(
            rowUuid: new CustomRowUuid('00000000-0000-0000-0000-000000000003'),
            values: new CustomRowValues([]),
            createdAt: null,
            updatedAt: null,
        );

        $repository = new class($expected) extends FakeCustomTableRepository
        {
            public ?CustomCellValuesInputDto $receivedInput = null;

            public function __construct(private readonly CustomRowEntity $expected) {}

            public function createRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomCellValuesInputDto $input): CustomRowEntity
            {
                $this->receivedInput = $input;

                return $this->expected;
            }
        };

        $useCase = new CreateCustomRowUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        $input = new CustomCellValuesInputDto(values: []);

        $result = ($useCase)(new CustomTableUuid('00000000-0000-0000-0000-000000000001'), $input);

        $this->assertSame($expected, $result);
        $this->assertSame($input, $repository->receivedInput);
    }

    /**
     * GetCustomRowUseCase が rowUuid を repository に渡す仕様を確認する。
     */
    public function test_get_row_use_case_delegates_to_repository(): void
    {
        $expected = new CustomRowEntity(
            rowUuid: new CustomRowUuid('00000000-0000-0000-0000-000000000003'),
            values: new CustomRowValues([]),
            createdAt: null,
            updatedAt: null,
        );

        $repository = new class($expected) extends FakeCustomTableRepository
        {
            public function __construct(private readonly CustomRowEntity $expected) {}

            public function getRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid): CustomRowEntity
            {
                return $this->expected;
            }
        };

        $useCase = new GetCustomRowUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        $result = ($useCase)(
            new CustomTableUuid('00000000-0000-0000-0000-000000000001'),
            new CustomRowUuid('00000000-0000-0000-0000-000000000003'),
        );

        $this->assertSame($expected, $result);
    }

    /**
     * UpdateCustomRowUseCase が input を repository に渡す仕様を確認する。
     */
    public function test_update_row_use_case_delegates_to_repository(): void
    {
        $expected = new CustomRowEntity(
            rowUuid: new CustomRowUuid('00000000-0000-0000-0000-000000000003'),
            values: new CustomRowValues([]),
            createdAt: null,
            updatedAt: null,
        );

        $repository = new class($expected) extends FakeCustomTableRepository
        {
            public ?CustomCellValuesInputDto $receivedInput = null;

            public function __construct(private readonly CustomRowEntity $expected) {}

            public function updateRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid, CustomCellValuesInputDto $input): CustomRowEntity
            {
                $this->receivedInput = $input;

                return $this->expected;
            }
        };

        $useCase = new UpdateCustomRowUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        $input = new CustomCellValuesInputDto(values: []);

        $result = ($useCase)(
            new CustomTableUuid('00000000-0000-0000-0000-000000000001'),
            new CustomRowUuid('00000000-0000-0000-0000-000000000003'),
            $input,
        );

        $this->assertSame($expected, $result);
        $this->assertSame($input, $repository->receivedInput);
    }

    /**
     * UpdateCustomCellUseCase が single cell input を repository に渡す仕様を確認する。
     */
    public function test_update_cell_use_case_delegates_to_repository(): void
    {
        $calls = 0;
        $repository = new class($calls) extends FakeCustomTableRepository
        {
            public ?CustomCellValueInputDto $receivedInput = null;

            public function __construct(private int &$calls) {}

            public function updateCell(
                CustomTableUserId $userId,
                CustomTableUuid $tableUuid,
                CustomRowUuid $rowUuid,
                CustomColumnUuid $columnUuid,
                CustomCellValueInputDto $input,
            ): void {
                $this->calls++;
                $this->receivedInput = $input;
            }
        };

        $useCase = new UpdateCustomCellUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        $input = new CustomCellValueInputDto(value: 'updated');

        ($useCase)(
            new CustomTableUuid('00000000-0000-0000-0000-000000000001'),
            new CustomRowUuid('00000000-0000-0000-0000-000000000003'),
            new CustomColumnUuid('00000000-0000-0000-0000-000000000004'),
            $input,
        );

        $this->assertSame(1, $calls);
        $this->assertSame($input, $repository->receivedInput);
    }

    /**
     * DeleteCustomRowUseCase が repository を呼び出す仕様を確認する。
     */
    public function test_delete_row_use_case_delegates_to_repository(): void
    {
        $calls = 0;
        $repository = new class($calls) extends FakeCustomTableRepository
        {
            public function __construct(private int &$calls) {}

            public function deleteRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid): void
            {
                $this->calls++;
            }
        };

        $useCase = new DeleteCustomRowUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        ($useCase)(
            new CustomTableUuid('00000000-0000-0000-0000-000000000001'),
            new CustomRowUuid('00000000-0000-0000-0000-000000000003'),
        );

        $this->assertSame(1, $calls);
    }
}
