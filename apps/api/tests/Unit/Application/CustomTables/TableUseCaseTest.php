<?php

namespace Tests\Unit\Application\CustomTables;

use App\Application\CustomTables\Dto\CreateCustomTableInputDto;
use App\Application\CustomTables\Dto\UpdateCustomTableInputDto;
use App\Application\CustomTables\UseCase\CreateCustomTableUseCase;
use App\Application\CustomTables\UseCase\DeleteCustomTableUseCase;
use App\Application\CustomTables\UseCase\GetCustomTableUseCase;
use App\Application\CustomTables\UseCase\ListCustomTablesUseCase;
use App\Application\CustomTables\UseCase\UpdateCustomTableUseCase;
use App\Domain\CustomTables\Entity\CustomTableEntity;
use App\Domain\CustomTables\ValueObject\CustomTableUserId;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Application\CustomTables\Support\FakeCurrentCustomTableUserRepository;
use Tests\Unit\Application\CustomTables\Support\FakeCustomTableRepository;

final class TableUseCaseTest extends TestCase
{
    /**
     * ListCustomTablesUseCase が現在の user id を repository に渡す仕様を確認する。
     * Action から user id 解決を Application 層へ移送した regression を検知する。
     */
    public function test_list_use_case_passes_current_user_id_to_repository(): void
    {
        $repository = new class extends FakeCustomTableRepository
        {
            public ?int $capturedUserId = null;

            public function listTables(CustomTableUserId $userId): array
            {
                $this->capturedUserId = $userId->getValue();

                return [];
            }
        };

        $useCase = new ListCustomTablesUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(42)));

        $this->assertSame([], ($useCase)());
        $this->assertSame(42, $repository->capturedUserId);
    }

    /**
     * CreateCustomTableUseCase が input を repository に渡し、戻り値を返す仕様を確認する。
     */
    public function test_create_use_case_delegates_to_repository(): void
    {
        $expected = new CustomTableEntity(
            tableUuid: new CustomTableUuid('00000000-0000-0000-0000-000000000001'),
            name: 'Sales',
            description: null,
            createdAt: null,
            updatedAt: null,
        );

        $repository = new class($expected) extends FakeCustomTableRepository
        {
            public ?CreateCustomTableInputDto $receivedInput = null;

            public function __construct(private readonly CustomTableEntity $expected) {}

            public function createTable(CustomTableUserId $userId, CreateCustomTableInputDto $input): CustomTableEntity
            {
                $this->receivedInput = $input;

                return $this->expected;
            }
        };

        $useCase = new CreateCustomTableUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        $input = new CreateCustomTableInputDto(name: 'Sales', description: null);

        $result = ($useCase)($input);

        $this->assertSame($expected, $result);
        $this->assertSame($input, $repository->receivedInput);
    }

    /**
     * GetCustomTableUseCase が tableUuid と user id を repository に渡す仕様を確認する。
     */
    public function test_get_use_case_delegates_to_repository(): void
    {
        $expected = new CustomTableEntity(
            tableUuid: new CustomTableUuid('00000000-0000-0000-0000-000000000001'),
            name: 'Sales',
            description: null,
            createdAt: null,
            updatedAt: null,
        );

        $repository = new class($expected) extends FakeCustomTableRepository
        {
            public function __construct(private readonly CustomTableEntity $expected) {}

            public function getTable(CustomTableUserId $userId, CustomTableUuid $tableUuid): CustomTableEntity
            {
                return $this->expected;
            }
        };

        $useCase = new GetCustomTableUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        $result = ($useCase)(new CustomTableUuid('00000000-0000-0000-0000-000000000001'));

        $this->assertSame($expected, $result);
    }

    /**
     * UpdateCustomTableUseCase が input を repository に渡す仕様を確認する。
     */
    public function test_update_use_case_delegates_to_repository(): void
    {
        $expected = new CustomTableEntity(
            tableUuid: new CustomTableUuid('00000000-0000-0000-0000-000000000001'),
            name: 'Updated',
            description: null,
            createdAt: null,
            updatedAt: null,
        );

        $repository = new class($expected) extends FakeCustomTableRepository
        {
            public ?UpdateCustomTableInputDto $receivedInput = null;

            public function __construct(private readonly CustomTableEntity $expected) {}

            public function updateTable(CustomTableUserId $userId, CustomTableUuid $tableUuid, UpdateCustomTableInputDto $input): CustomTableEntity
            {
                $this->receivedInput = $input;

                return $this->expected;
            }
        };

        $useCase = new UpdateCustomTableUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        $input = new UpdateCustomTableInputDto(name: 'Updated', descriptionProvided: false, description: null);

        $result = ($useCase)(new CustomTableUuid('00000000-0000-0000-0000-000000000001'), $input);

        $this->assertSame($expected, $result);
        $this->assertSame($input, $repository->receivedInput);
    }

    /**
     * DeleteCustomTableUseCase が repository を呼び出す仕様を確認する。
     */
    public function test_delete_use_case_delegates_to_repository(): void
    {
        $calls = 0;
        $repository = new class($calls) extends FakeCustomTableRepository
        {
            public function __construct(private int &$calls) {}

            public function deleteTable(CustomTableUserId $userId, CustomTableUuid $tableUuid): void
            {
                $this->calls++;
            }
        };

        $useCase = new DeleteCustomTableUseCase($repository, new FakeCurrentCustomTableUserRepository(new CustomTableUserId(1)));
        ($useCase)(new CustomTableUuid('00000000-0000-0000-0000-000000000001'));

        $this->assertSame(1, $calls);
    }
}
