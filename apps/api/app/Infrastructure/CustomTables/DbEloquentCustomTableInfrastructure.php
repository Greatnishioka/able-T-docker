<?php

namespace App\Infrastructure\CustomTables;

use App\Application\Common\Transaction\TransactionManager;
use App\Application\CustomTables\Dto\CreateCustomColumnInputDto;
use App\Application\CustomTables\Dto\CreateCustomTableInputDto;
use App\Application\CustomTables\Dto\CustomCellValueInputDto;
use App\Application\CustomTables\Dto\CustomCellValuesInputDto;
use App\Application\CustomTables\Dto\CustomColumnConstraintInputDto;
use App\Application\CustomTables\Dto\CustomColumnOptionInputDto;
use App\Application\CustomTables\Dto\SearchCustomRowsInputDto;
use App\Application\CustomTables\Dto\SearchCustomRowsSortInputDto;
use App\Application\CustomTables\Dto\UpdateCustomColumnInputDto;
use App\Application\CustomTables\Dto\UpdateCustomTableInputDto;
use App\Application\CustomTables\Dto\UpsertCustomTableMemberInputDto;
use App\Application\CustomTables\Port\CustomTableRepository;
use App\Application\CustomTables\Service\CustomColumnConstraintValidator;
use App\Domain\CustomTables\Entity\CustomColumnConstraintEntity;
use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Domain\CustomTables\Entity\CustomColumnOptionEntity;
use App\Domain\CustomTables\Entity\CustomColumnTypeEntity;
use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Domain\CustomTables\Entity\CustomRowSearchResultEntity;
use App\Domain\CustomTables\Entity\CustomTableEntity;
use App\Domain\CustomTables\Entity\CustomTableMemberEntity;
use App\Domain\CustomTables\Entity\CustomTableOverviewEntity;
use App\Domain\CustomTables\Entity\PaginationEntity;
use App\Domain\CustomTables\Exception\CustomColumnNotFoundException;
use App\Domain\CustomTables\Exception\CustomRowNotFoundException;
use App\Domain\CustomTables\Exception\CustomTableNotFoundException;
use App\Domain\CustomTables\Exception\CustomTableValidationException;
use App\Domain\CustomTables\Service\CustomCellValueFactory;
use App\Domain\CustomTables\ValueObject\Cell\BooleanCellValue;
use App\Domain\CustomTables\ValueObject\Cell\CustomCellValue;
use App\Domain\CustomTables\ValueObject\Cell\DateCellValue;
use App\Domain\CustomTables\ValueObject\Cell\NumberCellValue;
use App\Domain\CustomTables\ValueObject\Cell\SelectCellValue;
use App\Domain\CustomTables\ValueObject\Cell\TextCellValue;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use App\Domain\CustomTables\ValueObject\CustomColumnConstraintUuid;
use App\Domain\CustomTables\ValueObject\CustomColumnOptionUuid;
use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use App\Domain\CustomTables\ValueObject\CustomRowValues;
use App\Domain\CustomTables\ValueObject\CustomTableMemberRole as CustomTableMemberRoleValue;
use App\Domain\CustomTables\ValueObject\CustomTableMemberUserUuid;
use App\Domain\CustomTables\ValueObject\CustomTableOwner;
use App\Domain\CustomTables\ValueObject\CustomTableUserId;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use App\Models\CustomBooleanValue;
use App\Models\CustomColumn;
use App\Models\CustomColumnConstraint;
use App\Models\CustomColumnConstraintType;
use App\Models\CustomColumnOption;
use App\Models\CustomColumnType;
use App\Models\CustomDateValue;
use App\Models\CustomNumberValue;
use App\Models\CustomRow;
use App\Models\CustomSelectValue;
use App\Models\CustomTable;
use App\Models\CustomTableMember;
use App\Models\CustomTableMemberRole;
use App\Models\CustomTextValue;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use LogicException;

final class DbEloquentCustomTableInfrastructure implements CustomTableRepository
{
    public function __construct(
        private readonly TransactionManager $transactionManager,
        private readonly EloquentCustomRowSearchCompiler $searchCompiler,
        private readonly EloquentCustomRowSearchQueryApplier $searchQueryApplier,
        private readonly CustomColumnConstraintValidator $constraintValidator,
        private readonly CustomCellValueFactory $cellValueFactory,
    ) {}

    /**
     * @return list<CustomTableOverviewEntity>
     */
    public function listTables(CustomTableUserId $userId): array
    {
        return CustomTable::query()
            ->with(['detail', 'members.role', 'members.user'])
            ->withCount(['columns', 'rows'])
            ->whereHas('members', static fn ($query) => $query
                ->where('user_id', $userId->getValue()))
            ->orderByDesc('id')
            ->get()
            ->map(fn (CustomTable $table): CustomTableOverviewEntity => $this->tableOverviewPayload($table, $userId))
            ->all();
    }

    public function createTable(CustomTableUserId $userId, CreateCustomTableInputDto $input): CustomTableEntity
    {
        return $this->transactionManager->run(function () use ($userId, $input): CustomTableEntity {
            $table = CustomTable::query()->create([
                'table_uuid' => (string) Str::uuid(),
            ]);

            $table->detail()->create([
                'name' => $input->name,
                'description' => $input->description,
            ]);

            $ownerRole = CustomTableMemberRole::query()->where('code', 'owner')->firstOrFail();
            $table->members()->create([
                'user_id' => $userId->getValue(),
                'role_id' => $ownerRole->id,
            ]);

            return $this->tablePayload($table->load(['detail', 'members.role']));
        });
    }

    public function getTable(CustomTableUserId $userId, CustomTableUuid $tableUuid): CustomTableEntity
    {
        return $this->tablePayload($this->readableTable($userId, $tableUuid)->load(['detail', 'members.role']));
    }

    public function updateTable(CustomTableUserId $userId, CustomTableUuid $tableUuid, UpdateCustomTableInputDto $input): CustomTableEntity
    {
        return $this->transactionManager->run(function () use ($userId, $tableUuid, $input): CustomTableEntity {
            $table = $this->ownedTable($userId, $tableUuid)->load('detail');
            $table->detail?->fill([
                'name' => $input->name ?? $table->detail->name,
                'description' => $input->descriptionProvided ? $input->description : $table->detail->description,
            ])->save();

            return $this->tablePayload($table);
        });
    }

    public function deleteTable(CustomTableUserId $userId, CustomTableUuid $tableUuid): void
    {
        $this->ownedTable($userId, $tableUuid)->delete();
    }

    /**
     * @return list<CustomTableMemberEntity>
     */
    public function listMembers(CustomTableUserId $userId, CustomTableUuid $tableUuid): array
    {
        $table = $this->ownedTable($userId, $tableUuid);

        return $table->members()->with(['role', 'user'])->orderBy('id')->get()
            ->map(fn (CustomTableMember $member): CustomTableMemberEntity => $this->memberPayload($member))
            ->all();
    }

    public function upsertMember(CustomTableUserId $userId, CustomTableUuid $tableUuid, UpsertCustomTableMemberInputDto $input): CustomTableMemberEntity
    {
        return $this->transactionManager->run(function () use ($userId, $tableUuid, $input): CustomTableMemberEntity {
            $table = $this->ownedTable($userId, $tableUuid);
            $roleCode = $input->role->getValue();
            $role = $this->memberRole($roleCode);

            $member = User::query()->where('user_uuid', $input->userUuid->getValue())->first();
            if (! $member instanceof User) {
                throw CustomTableValidationException::invalidTableMemberUser();
            }

            if ($roleCode === 'owner') {
                $this->transferOwner($table, $userId, $member->id);
                $memberRecord = CustomTableMember::query()
                    ->where('table_id', $table->id)
                    ->where('user_id', $member->id)
                    ->with('role')
                    ->firstOrFail();
            } else {
                $existing = CustomTableMember::query()
                    ->where('table_id', $table->id)
                    ->where('user_id', $member->id)
                    ->with('role')
                    ->first();
                if ($existing instanceof CustomTableMember && $existing->role?->code === 'owner') {
                    throw CustomTableValidationException::cannotRemoveLastOwner();
                }

                $memberRecord = CustomTableMember::query()->updateOrCreate(
                    ['table_id' => $table->id, 'user_id' => $member->id],
                    ['role_id' => $role->id],
                );
                $memberRecord->setRelation('role', $role);
            }

            $memberRecord->setRelation('user', $member);

            return $this->memberPayload($memberRecord);
        });
    }

    public function deleteMember(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomTableMemberUserUuid $memberUserUuid): void
    {
        $this->transactionManager->run(function () use ($userId, $tableUuid, $memberUserUuid): void {
            $table = $this->ownedTable($userId, $tableUuid);

            $user = User::query()->where('user_uuid', $memberUserUuid->getValue())->first();
            if (! $user instanceof User) {
                throw CustomTableValidationException::invalidTableMemberUser();
            }

            $member = $table->members()->where('user_id', $user->id)->with('role')->first();

            if (! $member instanceof CustomTableMember) {
                throw CustomTableValidationException::invalidTableMemberUser();
            }

            if ($member->role?->code === 'owner') {
                throw CustomTableValidationException::cannotRemoveLastOwner();
            }

            $member->delete();
        });
    }

    /**
     * Eloquent member model を member Domain Entity に変換する。user / role relation が load 済みである前提。
     */
    private function memberPayload(CustomTableMember $member): CustomTableMemberEntity
    {
        return new CustomTableMemberEntity(
            new CustomTableMemberUserUuid((string) $member->user?->user_uuid),
            new CustomTableMemberRoleValue((string) $member->role?->code),
        );
    }

    /**
     * @return list<CustomColumnEntity>
     */
    public function listColumns(CustomTableUserId $userId, CustomTableUuid $tableUuid): array
    {
        $table = $this->readableTable($userId, $tableUuid);

        return $table->columns()->with(['detail.type', 'options', 'constraints.type'])->get()
            ->map(fn (CustomColumn $column): CustomColumnEntity => $this->columnPayload($column))
            ->all();
    }

    public function createColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CreateCustomColumnInputDto $input): CustomColumnEntity
    {
        return $this->transactionManager->run(function () use ($userId, $tableUuid, $input): CustomColumnEntity {
            $table = $this->writableTable($userId, $tableUuid);
            $type = $this->columnType($input->type->getValue());
            $this->validateOptionsForType($type->code, $input->options);
            $this->constraintValidator->validateDefinitions(new ColumnTypeCode($type->code), $input->constraints);

            $column = $table->columns()->create([
                'column_uuid' => (string) Str::uuid(),
                'sort_order' => $input->sortOrder ?? $this->nextSortOrder($table),
                'is_required' => $input->isRequired,
            ]);

            $column->detail()->create([
                'column_type_id' => $type->id,
                'name' => $input->name,
                'default_value' => $input->defaultValue,
            ]);

            $this->replaceOptions($column, $input->options);
            $this->replaceConstraints($column, $input->constraints);

            return $this->columnPayload($column->load(['detail.type', 'options', 'constraints.type']));
        });
    }

    public function getColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid): CustomColumnEntity
    {
        $table = $this->readableTable($userId, $tableUuid);

        return $this->columnPayload($this->ownedColumn($table, $columnUuid)->load(['detail.type', 'options', 'constraints.type']));
    }

    public function updateColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid, UpdateCustomColumnInputDto $input): CustomColumnEntity
    {
        return $this->transactionManager->run(function () use ($userId, $tableUuid, $columnUuid, $input): CustomColumnEntity {
            $table = $this->writableTable($userId, $tableUuid);
            $column = $this->ownedColumn($table, $columnUuid)->load(['detail.type', 'constraints.type']);
            $type = $input->type !== null ? $this->columnType($input->type->getValue()) : $column->detail->type;
            $constraints = $input->constraints ?? $this->constraintsInputFromColumn($column);

            $this->validateOptionsForType($type->code, $input->options);
            $this->constraintValidator->validateDefinitions(new ColumnTypeCode($type->code), $constraints);

            $column->update([
                'sort_order' => $input->sortOrder ?? $column->sort_order,
                'is_required' => $input->isRequired ?? $column->is_required,
            ]);

            $column->detail?->fill([
                'column_type_id' => $type->id,
                'name' => $input->name ?? $column->detail->name,
                'default_value' => $input->defaultValueProvided ? $input->defaultValue : $column->detail->default_value,
            ])->save();
            $column->detail?->setRelation('type', $type);

            if ($input->options !== null) {
                $this->replaceOptions($column, $input->options);
                $column->unsetRelation('options');
                $column->load('options');
            } else {
                $column->loadMissing('options');
            }

            if ($input->constraints !== null) {
                $this->replaceConstraints($column, $input->constraints);
                $column->unsetRelation('constraints');
                $column->load('constraints.type');
            } else {
                $column->loadMissing('constraints.type');
            }

            return $this->columnPayload($column);
        });
    }

    public function deleteColumn(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomColumnUuid $columnUuid): void
    {
        $this->transactionManager->run(function () use ($userId, $tableUuid, $columnUuid): void {
            $table = $this->writableTable($userId, $tableUuid);
            $column = $this->ownedColumn($table, $columnUuid);
            $this->deleteColumnValues($column->id);
            $column->delete();
        });
    }

    /**
     * @return list<CustomRowEntity>
     */
    public function listRows(CustomTableUserId $userId, CustomTableUuid $tableUuid): array
    {
        $table = $this->readableTable($userId, $tableUuid);

        return $table->rows()
            ->with($this->rowRelations())
            ->get()
            ->map(fn (CustomRow $row): CustomRowEntity => $this->rowPayload($row))
            ->all();
    }

    public function searchRows(CustomTableUserId $userId, CustomTableUuid $tableUuid, SearchCustomRowsInputDto $input): CustomRowSearchResultEntity
    {
        $table = $this->readableTable($userId, $tableUuid);
        $columns = $table->columns()->with(['detail.type', 'options'])->get();
        $columnsByUuid = $columns->keyBy('column_uuid');
        $query = $table->rows()->getQuery();
        $query->reorder()->select('custom_rows.*');

        foreach ($input->filters as $index => $filter) {
            $this->searchQueryApplier->applyCondition(
                $query,
                $this->searchCompiler->compileFilter($columnsByUuid, $filter, $index),
            );
        }

        if ($input->sort instanceof SearchCustomRowsSortInputDto) {
            $this->searchQueryApplier->applySort(
                $query,
                $this->searchCompiler->compileSort($columnsByUuid, $input->sort),
            );
        } else {
            $query->orderBy('custom_rows.id');
        }

        $paginator = $query->paginate($input->perPage, ['custom_rows.*'], 'page', $input->page);
        $rows = new EloquentCollection($paginator->getCollection()->all());
        $rows->load($this->rowRelations());

        return new CustomRowSearchResultEntity(
            rows: $rows->map(fn (CustomRow $row): CustomRowEntity => $this->rowPayload($row))->all(),
            pagination: $this->paginationPayload($paginator),
        );
    }

    public function createRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomCellValuesInputDto $input): CustomRowEntity
    {
        return $this->transactionManager->run(function () use ($userId, $tableUuid, $input): CustomRowEntity {
            $table = $this->writableTable($userId, $tableUuid);
            $columns = $table->columns()->with(['detail.type', 'options', 'constraints.type'])->get();

            $row = $table->rows()->create([
                'row_uuid' => (string) Str::uuid(),
            ]);

            $this->replaceRowValues($row, $columns, $input->values);

            return $this->rowPayload($row->load($this->rowRelations()));
        });
    }

    public function getRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid): CustomRowEntity
    {
        $table = $this->readableTable($userId, $tableUuid);

        return $this->rowPayload($this->ownedRow($table, $rowUuid)->load($this->rowRelations()));
    }

    public function updateRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid, CustomCellValuesInputDto $input): CustomRowEntity
    {
        return $this->transactionManager->run(function () use ($userId, $tableUuid, $rowUuid, $input): CustomRowEntity {
            $table = $this->writableTable($userId, $tableUuid);
            $row = $this->ownedRow($table, $rowUuid);
            $columns = $table->columns()->with(['detail.type', 'options', 'constraints.type'])->get();
            $this->replaceRowValues($row, $columns, $input->values);

            return $this->rowPayload($row->load($this->rowRelations()));
        });
    }

    public function updateCell(
        CustomTableUserId $userId,
        CustomTableUuid $tableUuid,
        CustomRowUuid $rowUuid,
        CustomColumnUuid $columnUuid,
        CustomCellValueInputDto $input,
    ): void {
        $this->transactionManager->run(function () use ($userId, $tableUuid, $rowUuid, $columnUuid, $input): void {
            $table = $this->writableTable($userId, $tableUuid);
            $row = $this->ownedRow($table, $rowUuid);
            $column = $this->ownedColumn($table, $columnUuid)->load(['detail.type', 'options', 'constraints.type']);

            try {
                $this->deleteCellValue($row->id, $column->id);
                $this->storeCellValue($row, $column, $input->value);
            } catch (CustomTableValidationException $exception) {
                throw new CustomTableValidationException('value', $exception->getMessage());
            }
        });
    }

    public function deleteRow(CustomTableUserId $userId, CustomTableUuid $tableUuid, CustomRowUuid $rowUuid): void
    {
        $this->transactionManager->run(function () use ($userId, $tableUuid, $rowUuid): void {
            $table = $this->writableTable($userId, $tableUuid);
            $row = $this->ownedRow($table, $rowUuid);
            $this->deleteRowValues($row->id);
            $row->delete();
        });
    }

    /**
     * @return list<CustomColumnTypeEntity>
     */
    public function columnTypes(): array
    {
        return CustomColumnType::query()
            ->orderBy('id')
            ->get(['code', 'name', 'description'])
            ->map(static fn (CustomColumnType $type): CustomColumnTypeEntity => new CustomColumnTypeEntity(
                code: new ColumnTypeCode($type->code),
                name: $type->name,
                description: $type->description,
            ))
            ->all();
    }

    private function ownedTable(CustomTableUserId $userId, CustomTableUuid $tableUuid): CustomTable
    {
        return $this->tableForRoles($userId, $tableUuid, ['owner']);
    }

    private function readableTable(CustomTableUserId $userId, CustomTableUuid $tableUuid): CustomTable
    {
        return $this->tableForRoles($userId, $tableUuid, ['owner', 'editor', 'viewer']);
    }

    private function writableTable(CustomTableUserId $userId, CustomTableUuid $tableUuid): CustomTable
    {
        return $this->tableForRoles($userId, $tableUuid, ['owner', 'editor']);
    }

    /**
     * @param  non-empty-list<string>  $roles
     */
    private function tableForRoles(CustomTableUserId $userId, CustomTableUuid $tableUuid, array $roles): CustomTable
    {
        $table = CustomTable::query()
            ->where('table_uuid', $tableUuid->getValue())
            ->whereHas('members', static fn ($query) => $query
                ->where('user_id', $userId->getValue())
                ->whereHas('role', static fn ($roleQuery) => $roleQuery->whereIn('code', $roles)))
            ->first();

        if (! $table instanceof CustomTable) {
            throw CustomTableNotFoundException::forUuid($tableUuid);
        }

        return $table;
    }

    private function memberRole(string $code): CustomTableMemberRole
    {
        $role = CustomTableMemberRole::query()->where('code', $code)->first();

        if (! $role instanceof CustomTableMemberRole) {
            throw CustomTableValidationException::invalidTableMemberRole();
        }

        return $role;
    }

    private function transferOwner(CustomTable $table, CustomTableUserId $currentOwnerId, int $nextOwnerUserId): void
    {
        $ownerRole = $this->memberRole('owner');
        $editorRole = $this->memberRole('editor');

        if ($currentOwnerId->getValue() === $nextOwnerUserId) {
            $table->members()->updateOrCreate(
                ['user_id' => $nextOwnerUserId],
                ['role_id' => $ownerRole->id],
            );

            return;
        }

        $table->members()->whereHas('role', static fn ($query) => $query->where('code', 'owner'))->update([
            'role_id' => $editorRole->id,
        ]);

        $table->members()->updateOrCreate(
            ['user_id' => $nextOwnerUserId],
            ['role_id' => $ownerRole->id],
        );
    }

    private function ownedColumn(CustomTable $table, CustomColumnUuid $columnUuid): CustomColumn
    {
        $column = $table->columns()->where('column_uuid', $columnUuid->getValue())->first();

        if (! $column instanceof CustomColumn) {
            throw CustomColumnNotFoundException::forUuid($columnUuid);
        }

        return $column;
    }

    private function ownedRow(CustomTable $table, CustomRowUuid $rowUuid): CustomRow
    {
        $row = $table->rows()->where('row_uuid', $rowUuid->getValue())->first();

        if (! $row instanceof CustomRow) {
            throw CustomRowNotFoundException::forUuid($rowUuid);
        }

        return $row;
    }

    private function columnType(string $code): CustomColumnType
    {
        $type = CustomColumnType::query()->where('code', $code)->first();

        if (! $type instanceof CustomColumnType) {
            throw CustomTableValidationException::unknownColumnType();
        }

        return $type;
    }

    /**
     * column type と option 指定の組み合わせ不変条件を検証する。
     *
     * @param  list<CustomColumnOptionInputDto>|null  $options  null は未指定（update 時のみ）
     */
    private function validateOptionsForType(string $type, ?array $options): void
    {
        if ($type === 'select' && ($options === null || $options === [])) {
            throw CustomTableValidationException::selectColumnRequiresOptions();
        }

        if ($type !== 'select' && $options !== null && $options !== []) {
            throw CustomTableValidationException::optionsOnlySupportedForSelect();
        }
    }

    private function nextSortOrder(CustomTable $table): int
    {
        return ((int) $table->columns()->max('sort_order')) + 1;
    }

    /**
     * @param  list<CustomColumnOptionInputDto>  $options
     */
    private function replaceOptions(CustomColumn $column, array $options): void
    {
        $column->options()->delete();

        foreach ($options as $index => $option) {
            $column->options()->create([
                'option_uuid' => (string) Str::uuid(),
                'label' => $option->label,
                'value' => $option->value,
                'sort_order' => $option->sortOrder ?? $index + 1,
            ]);
        }
    }

    /**
     * @param  list<CustomColumnConstraintInputDto>  $constraints
     */
    private function replaceConstraints(CustomColumn $column, array $constraints): void
    {
        $column->constraints()->delete();

        foreach ($constraints as $constraint) {
            $type = $this->constraintType($constraint->code);
            $column->constraints()->create([
                'constraint_uuid' => (string) Str::uuid(),
                'constraint_type_id' => $type->id,
                'parameters' => $constraint->parameters,
            ]);
        }
    }

    private function constraintType(string $code): CustomColumnConstraintType
    {
        $type = CustomColumnConstraintType::query()->where('code', $code)->first();

        if (! $type instanceof CustomColumnConstraintType) {
            throw CustomTableValidationException::unknownColumnConstraintType('constraints.*.code');
        }

        return $type;
    }

    /**
     * @return list<CustomColumnConstraintInputDto>
     */
    private function constraintsInputFromColumn(CustomColumn $column): array
    {
        return $column->constraints->map(static fn (CustomColumnConstraint $constraint): CustomColumnConstraintInputDto => new CustomColumnConstraintInputDto(
            code: (string) $constraint->type?->code,
            parameters: $constraint->parameters,
        ))->all();
    }

    /**
     * @param  EloquentCollection<int, CustomColumn>  $columns
     * @param  array<string, string|int|float|bool|null>  $values
     */
    private function replaceRowValues(CustomRow $row, EloquentCollection $columns, array $values): void
    {
        $columnsByUuid = $columns->keyBy('column_uuid');

        foreach ($values as $columnUuid => $value) {
            if (! $columnsByUuid->has($columnUuid)) {
                throw CustomTableValidationException::unknownCellColumn((string) $columnUuid);
            }
        }

        foreach ($columns as $column) {
            if (! array_key_exists($column->column_uuid, $values)) {
                continue;
            }

            $this->deleteCellValue($row->id, $column->id);
            $this->storeCellValue($row, $column, $values[$column->column_uuid]);
        }
    }

    private function storeCellValue(CustomRow $row, CustomColumn $column, string|int|float|bool|null $value): void
    {
        $type = new ColumnTypeCode((string) $column->detail->type->code);
        $cellValue = $this->cellValueFactory->fromRaw($type, $column->column_uuid, $value);

        if ($cellValue === null) {
            return;
        }

        if ($cellValue instanceof TextCellValue || $cellValue instanceof NumberCellValue || $cellValue instanceof DateCellValue) {
            $this->constraintValidator->validateCellValue(
                $column->column_uuid,
                $cellValue,
                $this->constraintsInputFromColumn($column->loadMissing('constraints.type')),
            );
        }

        $this->persistCellValue($row, $column, $cellValue);
    }

    private function persistCellValue(CustomRow $row, CustomColumn $column, CustomCellValue $cellValue): void
    {
        match (true) {
            $cellValue instanceof TextCellValue => CustomTextValue::query()->create([
                'row_id' => $row->id,
                'column_id' => $column->id,
                'value' => $cellValue->value,
            ]),
            $cellValue instanceof NumberCellValue => CustomNumberValue::query()->create([
                'row_id' => $row->id,
                'column_id' => $column->id,
                'value' => $cellValue->value,
            ]),
            $cellValue instanceof BooleanCellValue => CustomBooleanValue::query()->create([
                'row_id' => $row->id,
                'column_id' => $column->id,
                'value' => $cellValue->value,
            ]),
            $cellValue instanceof DateCellValue => CustomDateValue::query()->create([
                'row_id' => $row->id,
                'column_id' => $column->id,
                'value' => $cellValue->value,
            ]),
            $cellValue instanceof SelectCellValue => $this->persistSelectCellValue($row, $column, $cellValue),
            default => throw new LogicException('Unsupported CustomCellValue implementation.'),
        };
    }

    private function persistSelectCellValue(CustomRow $row, CustomColumn $column, SelectCellValue $cellValue): void
    {
        $option = $column->options->firstWhere('option_uuid', $cellValue->optionUuid->getValue());

        if (! $option instanceof CustomColumnOption) {
            throw CustomTableValidationException::cellOptionInvalid($column->column_uuid);
        }

        CustomSelectValue::query()->create([
            'row_id' => $row->id,
            'column_id' => $column->id,
            'selected_option_id' => $option->id,
        ]);
    }

    private function deleteColumnValues(int $columnId): void
    {
        CustomTextValue::query()->where('column_id', $columnId)->delete();
        CustomNumberValue::query()->where('column_id', $columnId)->delete();
        CustomBooleanValue::query()->where('column_id', $columnId)->delete();
        CustomDateValue::query()->where('column_id', $columnId)->delete();
        CustomSelectValue::query()->where('column_id', $columnId)->delete();
    }

    private function deleteRowValues(int $rowId): void
    {
        CustomTextValue::query()->where('row_id', $rowId)->delete();
        CustomNumberValue::query()->where('row_id', $rowId)->delete();
        CustomBooleanValue::query()->where('row_id', $rowId)->delete();
        CustomDateValue::query()->where('row_id', $rowId)->delete();
        CustomSelectValue::query()->where('row_id', $rowId)->delete();
    }

    private function deleteCellValue(int $rowId, int $columnId): void
    {
        CustomTextValue::query()->where('row_id', $rowId)->where('column_id', $columnId)->delete();
        CustomNumberValue::query()->where('row_id', $rowId)->where('column_id', $columnId)->delete();
        CustomBooleanValue::query()->where('row_id', $rowId)->where('column_id', $columnId)->delete();
        CustomDateValue::query()->where('row_id', $rowId)->where('column_id', $columnId)->delete();
        CustomSelectValue::query()->where('row_id', $rowId)->where('column_id', $columnId)->delete();
    }

    /**
     * @return list<string>
     */
    private function rowRelations(): array
    {
        return [
            'textValues.column',
            'numberValues.column',
            'booleanValues.column',
            'dateValues.column',
            'selectValues.column',
            'selectValues.selectedOption',
        ];
    }

    private function tablePayload(CustomTable $table): CustomTableEntity
    {
        return new CustomTableEntity(
            tableUuid: new CustomTableUuid($table->table_uuid),
            name: $table->detail?->name,
            description: $table->detail?->description,
            createdAt: $table->created_at?->toISOString(),
            updatedAt: $table->updated_at?->toISOString(),
        );
    }

    /**
     * 一覧用に custom table を overview サマリ Entity へ変換する。
     * detail / members.role / members.user の eager load と columns/rows の withCount が前提。
     */
    private function tableOverviewPayload(CustomTable $table, CustomTableUserId $userId): CustomTableOverviewEntity
    {
        $members = $table->members;
        $ownerMember = $members->first(static fn (CustomTableMember $member): bool => $member->role?->code === 'owner');
        $currentMember = $members->first(static fn (CustomTableMember $member): bool => $member->user_id === $userId->getValue());

        $owner = null;
        if ($ownerMember instanceof CustomTableMember && $ownerMember->user instanceof User) {
            $owner = new CustomTableOwner(
                new CustomTableMemberUserUuid((string) $ownerMember->user->user_uuid),
                $ownerMember->user->name,
                $ownerMember->user->email,
            );
        }

        return new CustomTableOverviewEntity(
            tableUuid: new CustomTableUuid($table->table_uuid),
            name: $table->detail?->name,
            description: $table->detail?->description,
            role: new CustomTableMemberRoleValue((string) $currentMember?->role?->code),
            owner: $owner,
            memberCount: $members->count(),
            columnCount: (int) $table->columns_count,
            rowCount: (int) $table->rows_count,
            createdAt: $table->created_at?->toISOString(),
            updatedAt: $table->updated_at?->toISOString(),
        );
    }

    private function columnPayload(CustomColumn $column): CustomColumnEntity
    {
        return new CustomColumnEntity(
            columnUuid: new CustomColumnUuid($column->column_uuid),
            name: $column->detail?->name,
            type: $column->detail?->type?->code === null ? null : new ColumnTypeCode($column->detail->type->code),
            defaultValue: $column->detail?->default_value,
            sortOrder: $column->sort_order,
            isRequired: $column->is_required,
            options: $column->options->map(static fn (CustomColumnOption $option): CustomColumnOptionEntity => new CustomColumnOptionEntity(
                optionUuid: new CustomColumnOptionUuid($option->option_uuid),
                label: $option->label,
                value: $option->value,
                sortOrder: $option->sort_order,
            ))->all(),
            constraints: $column->constraints->map(static fn (CustomColumnConstraint $constraint): CustomColumnConstraintEntity => new CustomColumnConstraintEntity(
                constraintUuid: new CustomColumnConstraintUuid($constraint->constraint_uuid),
                code: (string) $constraint->type?->code,
                parameters: $constraint->parameters,
            ))->all(),
            createdAt: $column->created_at?->toISOString(),
            updatedAt: $column->updated_at?->toISOString(),
        );
    }

    /**
     * @return array<string, string|bool|null>
     */
    private function rowValues(CustomRow $row): array
    {
        $values = [];

        foreach ($row->textValues as $value) {
            $values[$value->column->column_uuid ?? $this->columnUuid((int) $value->column_id)] = $value->value;
        }

        foreach ($row->numberValues as $value) {
            $values[$value->column->column_uuid ?? $this->columnUuid((int) $value->column_id)] = (string) $value->value;
        }

        foreach ($row->booleanValues as $value) {
            $values[$value->column->column_uuid ?? $this->columnUuid((int) $value->column_id)] = (bool) $value->value;
        }

        foreach ($row->dateValues as $value) {
            $values[$value->column->column_uuid ?? $this->columnUuid((int) $value->column_id)] = is_string($value->value) ? $value->value : $value->value->format('Y-m-d');
        }

        foreach ($row->selectValues as $value) {
            $values[$value->column->column_uuid ?? $this->columnUuid((int) $value->column_id)] = $value->selectedOption?->option_uuid;
        }

        return $values;
    }

    private function rowPayload(CustomRow $row): CustomRowEntity
    {
        return new CustomRowEntity(
            rowUuid: new CustomRowUuid($row->row_uuid),
            values: new CustomRowValues($this->rowValues($row)),
            createdAt: $row->created_at?->toISOString(),
            updatedAt: $row->updated_at?->toISOString(),
        );
    }

    /**
     * paginator を Domain data に変換する。
     *
     * @param  LengthAwarePaginator<int, CustomRow>  $paginator
     */
    private function paginationPayload(LengthAwarePaginator $paginator): PaginationEntity
    {
        return new PaginationEntity(
            currentPage: $paginator->currentPage(),
            perPage: $paginator->perPage(),
            total: $paginator->total(),
            lastPage: $paginator->lastPage(),
        );
    }

    private function columnUuid(int $columnId): string
    {
        return (string) CustomColumn::query()->whereKey($columnId)->value('column_uuid');
    }
}
