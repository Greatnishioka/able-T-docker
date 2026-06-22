<?php

namespace Tests\Unit\Application\CustomTables;

use App\Application\CustomTables\Dto\CreateCustomColumnInputDto;
use App\Application\CustomTables\Dto\UpdateCustomColumnInputDto;
use App\Application\CustomTables\UseCase\CreateCustomColumnUseCase;
use App\Application\CustomTables\UseCase\DeleteCustomColumnUseCase;
use App\Application\CustomTables\UseCase\GetCustomColumnUseCase;
use App\Application\CustomTables\UseCase\ListCustomColumnsUseCase;
use App\Application\CustomTables\UseCase\ListCustomColumnTypesUseCase;
use App\Application\CustomTables\UseCase\UpdateCustomColumnUseCase;
use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Domain\CustomTables\Entity\CustomColumnTypeEntity;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomTableUserId;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Application\CustomTables\Support\FakeCurrentCustomTableUserRepository;
use Tests\Unit\Application\CustomTables\Support\FakeCustomTableRepository;

final class ColumnUseCaseTest extends TestCase
{
    /**
     * ListCustomColumnsUseCase が tableUuid と user id を repository に渡す仕様を確認する。
     */
    public function test_list_columns_use_case_delegates_to_repository(): void
    {
        $repository = new class extends FakeCustomTableRepository
        {
            public function listColumns(CustomTableUserId $userId, CustomTableUuid $tableUuid): array
            {
                return [];
            }
        };

        $useCase = new ListCustomColumnsUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        $result = ($useCase)(new CustomTableUuid('00000000-0000-0000-0000-000000000001'));

        $this->assertSame([], $result);
    }

    /**
     * CreateCustomColumnUseCase が input を repository に渡す仕様を確認する。
     */
    public function test_create_column_use_case_delegates_to_repository(): void
    {
        $expected = new CustomColumnEntity(
            columnUuid: new CustomColumnUuid('00000000-0000-0000-0000-000000000002'),
            name: 'Memo',
            type: new ColumnTypeCode('text'),
            defaultValue: null,
            sortOrder: 1,
            isRequired: false,
            options: [],
            constraints: [],
            createdAt: null,
            updatedAt: null,
        );

        $repository = new class($expected) extends FakeCustomTableRepository
        {
            public ?CreateCustomColumnInputDto $receivedInput = null;

            public function __construct(private readonly CustomColumnEntity $expected) {}

            public function createColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CreateCustomColumnInputDto $input): CustomColumnEntity
            {
                $this->receivedInput = $input;

                return $this->expected;
            }
        };

        $useCase = new CreateCustomColumnUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        $input = new CreateCustomColumnInputDto(
            name: 'Memo',
            type: new ColumnTypeCode('text'),
            defaultValue: null,
            sortOrder: null,
            isRequired: false,
            options: [],
            constraints: [],
        );

        $result = ($useCase)(new CustomTableUuid('00000000-0000-0000-0000-000000000001'), $input);

        $this->assertSame($expected, $result);
        $this->assertSame($input, $repository->receivedInput);
    }

    /**
     * GetCustomColumnUseCase が column を取得する仕様を確認する。
     */
    public function test_get_column_use_case_delegates_to_repository(): void
    {
        $expected = new CustomColumnEntity(
            columnUuid: new CustomColumnUuid('00000000-0000-0000-0000-000000000002'),
            name: 'Memo',
            type: new ColumnTypeCode('text'),
            defaultValue: null,
            sortOrder: 1,
            isRequired: false,
            options: [],
            constraints: [],
            createdAt: null,
            updatedAt: null,
        );

        $repository = new class($expected) extends FakeCustomTableRepository
        {
            public function __construct(private readonly CustomColumnEntity $expected) {}

            public function getColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid): CustomColumnEntity
            {
                return $this->expected;
            }
        };

        $useCase = new GetCustomColumnUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        $result = ($useCase)(
            new CustomTableUuid('00000000-0000-0000-0000-000000000001'),
            new CustomColumnUuid('00000000-0000-0000-0000-000000000002'),
        );

        $this->assertSame($expected, $result);
    }

    /**
     * UpdateCustomColumnUseCase が input を repository に渡す仕様を確認する。
     */
    public function test_update_column_use_case_delegates_to_repository(): void
    {
        $expected = new CustomColumnEntity(
            columnUuid: new CustomColumnUuid('00000000-0000-0000-0000-000000000002'),
            name: 'Updated',
            type: new ColumnTypeCode('text'),
            defaultValue: null,
            sortOrder: 1,
            isRequired: false,
            options: [],
            constraints: [],
            createdAt: null,
            updatedAt: null,
        );

        $repository = new class($expected) extends FakeCustomTableRepository
        {
            public ?UpdateCustomColumnInputDto $receivedInput = null;

            public function __construct(private readonly CustomColumnEntity $expected) {}

            public function updateColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid, UpdateCustomColumnInputDto $input): CustomColumnEntity
            {
                $this->receivedInput = $input;

                return $this->expected;
            }
        };

        $useCase = new UpdateCustomColumnUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        $input = new UpdateCustomColumnInputDto(
            name: 'Updated',
            type: null,
            defaultValueProvided: false,
            defaultValue: null,
            sortOrder: null,
            isRequired: null,
            options: null,
            constraints: null,
        );

        $result = ($useCase)(
            new CustomTableUuid('00000000-0000-0000-0000-000000000001'),
            new CustomColumnUuid('00000000-0000-0000-0000-000000000002'),
            $input,
        );

        $this->assertSame($expected, $result);
        $this->assertSame($input, $repository->receivedInput);
    }

    /**
     * DeleteCustomColumnUseCase が repository を呼び出す仕様を確認する。
     */
    public function test_delete_column_use_case_delegates_to_repository(): void
    {
        $calls = 0;
        $repository = new class($calls) extends FakeCustomTableRepository
        {
            public function __construct(private int &$calls) {}

            public function deleteColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid): void
            {
                $this->calls++;
            }
        };

        $useCase = new DeleteCustomColumnUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        ($useCase)(
            new CustomTableUuid('00000000-0000-0000-0000-000000000001'),
            new CustomColumnUuid('00000000-0000-0000-0000-000000000002'),
        );

        $this->assertSame(1, $calls);
    }

    /**
     * ListCustomColumnTypesUseCase が user に依存せず column type 一覧を返す仕様を確認する。
     */
    public function test_list_column_types_use_case_delegates_to_repository(): void
    {
        $expected = [
            new CustomColumnTypeEntity(code: new ColumnTypeCode('text'), name: 'Text', description: null),
        ];

        $repository = new class($expected) extends FakeCustomTableRepository
        {
            /**
             * @param  list<CustomColumnTypeEntity>  $expected
             */
            public function __construct(private readonly array $expected) {}

            public function columnTypes(): array
            {
                return $this->expected;
            }
        };

        $useCase = new ListCustomColumnTypesUseCase($repository);

        $this->assertSame($expected, ($useCase)());
    }
}
