<?php

namespace App\Infrastructure\Dashboards;

use App\Application\Common\Transaction\TransactionManager;
use App\Application\Dashboards\Dto\CreateDashboardInputDto;
use App\Application\Dashboards\Dto\CreateWidgetInputDto;
use App\Application\Dashboards\Dto\UpdateDashboardInputDto;
use App\Application\Dashboards\Dto\UpdateWidgetInputDto;
use App\Application\Dashboards\Dto\UpsertDashboardMemberInputDto;
use App\Application\Dashboards\Dto\WidgetFilterInputDto;
use App\Application\Dashboards\Port\DashboardRepository;
use App\Domain\Dashboards\Entity\DashboardEntity;
use App\Domain\Dashboards\Entity\DashboardMemberEntity;
use App\Domain\Dashboards\Entity\DashboardOverviewEntity;
use App\Domain\Dashboards\Entity\WidgetEntity;
use App\Domain\Dashboards\Entity\WidgetResultEntity;
use App\Domain\Dashboards\Exception\DashboardNotFoundException;
use App\Domain\Dashboards\Exception\DashboardValidationException;
use App\Domain\Dashboards\Exception\WidgetNotFoundException;
use App\Domain\Dashboards\ValueObject\DashboardMemberRole as DashboardMemberRoleValue;
use App\Domain\Dashboards\ValueObject\DashboardMemberUserUuid;
use App\Domain\Dashboards\ValueObject\DashboardOwner;
use App\Domain\Dashboards\ValueObject\DashboardShareToken;
use App\Domain\Dashboards\ValueObject\DashboardUserId;
use App\Domain\Dashboards\ValueObject\DashboardUuid;
use App\Domain\Dashboards\ValueObject\DashboardVisibility as DashboardVisibilityValue;
use App\Domain\Dashboards\ValueObject\WidgetColumnUuid;
use App\Domain\Dashboards\ValueObject\WidgetFilterCriterion;
use App\Domain\Dashboards\ValueObject\WidgetMetric as WidgetMetricValue;
use App\Domain\Dashboards\ValueObject\WidgetSortDirection as WidgetSortDirectionValue;
use App\Domain\Dashboards\ValueObject\WidgetSourceTableUuid;
use App\Domain\Dashboards\ValueObject\WidgetType as WidgetTypeValue;
use App\Domain\Dashboards\ValueObject\WidgetUuid;
use App\Models\CustomColumn;
use App\Models\CustomRow;
use App\Models\CustomTable;
use App\Models\Dashboard;
use App\Models\DashboardMember;
use App\Models\DashboardMemberRole;
use App\Models\DashboardVisibility;
use App\Models\FilterOperator;
use App\Models\SortDirection;
use App\Models\User;
use App\Models\Widget;
use App\Models\WidgetFilter;
use App\Models\WidgetMetric;
use App\Models\WidgetType;
use Illuminate\Support\Str;

final class DbEloquentDashboardInfrastructure implements DashboardRepository
{
    public function __construct(
        private readonly TransactionManager $transactionManager,
    ) {}

    /**
     * @return list<DashboardOverviewEntity>
     */
    public function listDashboards(DashboardUserId $userId): array
    {
        return Dashboard::query()
            ->with(['detail', 'visibility', 'members.role', 'members.user'])
            ->whereHas('members', static fn ($query) => $query->where('user_id', $userId->getValue()))
            ->orderByDesc('id')
            ->get()
            ->map(fn (Dashboard $dashboard): DashboardOverviewEntity => $this->overviewPayload($dashboard, $userId))
            ->all();
    }

    public function createDashboard(DashboardUserId $userId, CreateDashboardInputDto $input): DashboardEntity
    {
        return $this->transactionManager->run(function () use ($userId, $input): DashboardEntity {
            $visibility = $this->visibility($input->visibility->getValue());

            $dashboard = Dashboard::query()->create([
                'dashboard_uuid' => (string) Str::uuid(),
                'visibility_id' => $visibility->id,
                'share_token' => (string) Str::uuid(),
            ]);

            $dashboard->detail()->create([
                'name' => $input->name,
                'description' => $input->description,
            ]);

            $ownerRole = $this->memberRole('owner');
            $dashboard->members()->create([
                'user_id' => $userId->getValue(),
                'role_id' => $ownerRole->id,
            ]);

            return $this->dashboardPayload($dashboard->load(['detail', 'visibility', 'members.role', 'members.user']), $userId);
        });
    }

    public function getDashboard(DashboardUserId $userId, DashboardUuid $dashboardUuid): DashboardEntity
    {
        return $this->dashboardPayload($this->readableDashboard($userId, $dashboardUuid), $userId);
    }

    public function updateDashboard(DashboardUserId $userId, DashboardUuid $dashboardUuid, UpdateDashboardInputDto $input): DashboardEntity
    {
        return $this->transactionManager->run(function () use ($userId, $dashboardUuid, $input): DashboardEntity {
            $dashboard = $this->ownedDashboard($userId, $dashboardUuid)->load('detail');

            if ($input->visibility instanceof DashboardVisibilityValue) {
                $dashboard->visibility_id = $this->visibility($input->visibility->getValue())->id;
                $dashboard->save();
            }

            $dashboard->detail?->fill([
                'name' => $input->name ?? $dashboard->detail->name,
                'description' => $input->descriptionProvided ? $input->description : $dashboard->detail->description,
            ])->save();

            return $this->dashboardPayload($dashboard->load(['detail', 'visibility', 'members.role', 'members.user']), $userId);
        });
    }

    public function deleteDashboard(DashboardUserId $userId, DashboardUuid $dashboardUuid): void
    {
        $this->ownedDashboard($userId, $dashboardUuid)->delete();
    }

    /**
     * @return list<DashboardMemberEntity>
     */
    public function listMembers(DashboardUserId $userId, DashboardUuid $dashboardUuid): array
    {
        $dashboard = $this->ownedDashboard($userId, $dashboardUuid);

        return $dashboard->members()->with(['role', 'user'])->orderBy('id')->get()
            ->map(fn (DashboardMember $member): DashboardMemberEntity => $this->memberPayload($member))
            ->all();
    }

    public function upsertMember(DashboardUserId $userId, DashboardUuid $dashboardUuid, UpsertDashboardMemberInputDto $input): DashboardMemberEntity
    {
        return $this->transactionManager->run(function () use ($userId, $dashboardUuid, $input): DashboardMemberEntity {
            $dashboard = $this->ownedDashboard($userId, $dashboardUuid);
            $roleCode = $input->role->getValue();
            $role = $this->memberRole($roleCode);

            $member = User::query()->where('user_uuid', $input->userUuid->getValue())->first();
            if (! $member instanceof User) {
                throw DashboardValidationException::invalidMemberUser();
            }

            if ($roleCode === 'owner') {
                $this->transferOwner($dashboard, $member->id);
                $record = DashboardMember::query()
                    ->where('dashboard_id', $dashboard->id)
                    ->where('user_id', $member->id)
                    ->with('role')
                    ->firstOrFail();
            } else {
                $existing = DashboardMember::query()
                    ->where('dashboard_id', $dashboard->id)
                    ->where('user_id', $member->id)
                    ->with('role')
                    ->first();
                if ($existing instanceof DashboardMember && $existing->role?->code === 'owner') {
                    throw DashboardValidationException::cannotRemoveLastOwner();
                }

                $record = DashboardMember::query()->updateOrCreate(
                    ['dashboard_id' => $dashboard->id, 'user_id' => $member->id],
                    ['role_id' => $role->id],
                );
                $record->setRelation('role', $role);
            }

            $record->setRelation('user', $member);

            return $this->memberPayload($record);
        });
    }

    public function deleteMember(DashboardUserId $userId, DashboardUuid $dashboardUuid, DashboardMemberUserUuid $memberUserUuid): void
    {
        $this->transactionManager->run(function () use ($userId, $dashboardUuid, $memberUserUuid): void {
            $dashboard = $this->ownedDashboard($userId, $dashboardUuid);

            $user = User::query()->where('user_uuid', $memberUserUuid->getValue())->first();
            if (! $user instanceof User) {
                throw DashboardValidationException::invalidMemberUser();
            }

            $member = $dashboard->members()->where('user_id', $user->id)->with('role')->first();
            if (! $member instanceof DashboardMember) {
                throw DashboardValidationException::invalidMemberUser();
            }

            if ($member->role?->code === 'owner') {
                throw DashboardValidationException::cannotRemoveLastOwner();
            }

            $member->delete();
        });
    }

    /**
     * @return list<WidgetEntity>
     */
    public function listWidgets(DashboardUserId $userId, DashboardUuid $dashboardUuid): array
    {
        $dashboard = $this->readableDashboard($userId, $dashboardUuid);

        return $dashboard->widgets()->with($this->widgetRelations())->get()
            ->map(fn (Widget $widget): WidgetEntity => $this->widgetPayload($widget))
            ->all();
    }

    public function createWidget(DashboardUserId $userId, DashboardUuid $dashboardUuid, CreateWidgetInputDto $input): WidgetEntity
    {
        return $this->transactionManager->run(function () use ($userId, $dashboardUuid, $input): WidgetEntity {
            $dashboard = $this->writableDashboard($userId, $dashboardUuid);
            $sourceTable = $this->resolveSourceTable($dashboard, $input->sourceTableUuid);

            $widget = Widget::query()->create([
                'widget_uuid' => (string) Str::uuid(),
                'dashboard_id' => $dashboard->id,
                'source_table_id' => $sourceTable->id,
                'widget_type_id' => $this->resolveWidgetType($input->type->getValue())->id,
                'title' => $input->title,
                'metric_id' => $input->metric instanceof WidgetMetricValue ? $this->resolveWidgetMetric($input->metric->getValue())->id : null,
                'group_by_column_id' => $input->groupByColumnUuid instanceof WidgetColumnUuid ? $this->resolveColumn($sourceTable, $input->groupByColumnUuid, 'group_by_column_uuid')->id : null,
                'value_column_id' => $input->valueColumnUuid instanceof WidgetColumnUuid ? $this->resolveColumn($sourceTable, $input->valueColumnUuid, 'value_column_uuid')->id : null,
                'sort_column_id' => $input->sortColumnUuid instanceof WidgetColumnUuid ? $this->resolveColumn($sourceTable, $input->sortColumnUuid, 'sort_column_uuid')->id : null,
                'sort_direction_id' => $input->sortDirection instanceof WidgetSortDirectionValue ? $this->resolveSortDirection($input->sortDirection->getValue())->id : null,
                'limit_count' => $input->limit,
                'position' => $input->position ?? 0,
            ]);

            $this->persistWidgetFilters($widget, $sourceTable, $input->filters);

            return $this->widgetPayload($widget->load($this->widgetRelations()));
        });
    }

    public function updateWidget(DashboardUserId $userId, DashboardUuid $dashboardUuid, WidgetUuid $widgetUuid, UpdateWidgetInputDto $input): WidgetEntity
    {
        return $this->transactionManager->run(function () use ($userId, $dashboardUuid, $widgetUuid, $input): WidgetEntity {
            $dashboard = $this->writableDashboard($userId, $dashboardUuid);
            $widget = $this->findWidget($dashboard, $widgetUuid);
            $sourceTable = $widget->sourceTable;

            $attributes = [];
            if ($input->has('title')) {
                $attributes['title'] = $input->title;
            }
            if ($input->has('type') && $input->type instanceof WidgetTypeValue) {
                $attributes['widget_type_id'] = $this->resolveWidgetType($input->type->getValue())->id;
            }
            if ($input->has('metric')) {
                $attributes['metric_id'] = $input->metric instanceof WidgetMetricValue ? $this->resolveWidgetMetric($input->metric->getValue())->id : null;
            }
            if ($input->has('group_by_column_uuid')) {
                $attributes['group_by_column_id'] = $input->groupByColumnUuid instanceof WidgetColumnUuid ? $this->resolveColumn($sourceTable, $input->groupByColumnUuid, 'group_by_column_uuid')->id : null;
            }
            if ($input->has('value_column_uuid')) {
                $attributes['value_column_id'] = $input->valueColumnUuid instanceof WidgetColumnUuid ? $this->resolveColumn($sourceTable, $input->valueColumnUuid, 'value_column_uuid')->id : null;
            }
            if ($input->has('sort_column_uuid')) {
                $attributes['sort_column_id'] = $input->sortColumnUuid instanceof WidgetColumnUuid ? $this->resolveColumn($sourceTable, $input->sortColumnUuid, 'sort_column_uuid')->id : null;
            }
            if ($input->has('sort_direction')) {
                $attributes['sort_direction_id'] = $input->sortDirection instanceof WidgetSortDirectionValue ? $this->resolveSortDirection($input->sortDirection->getValue())->id : null;
            }
            if ($input->has('limit')) {
                $attributes['limit_count'] = $input->limit;
            }
            if ($input->has('position')) {
                $attributes['position'] = $input->position ?? 0;
            }

            $widget->update($attributes);

            if ($input->has('filters') && $input->filters !== null) {
                $widget->filters()->delete();
                $this->persistWidgetFilters($widget, $sourceTable, $input->filters);
            }

            return $this->widgetPayload($widget->load($this->widgetRelations()));
        });
    }

    public function deleteWidget(DashboardUserId $userId, DashboardUuid $dashboardUuid, WidgetUuid $widgetUuid): void
    {
        $this->transactionManager->run(function () use ($userId, $dashboardUuid, $widgetUuid): void {
            $dashboard = $this->writableDashboard($userId, $dashboardUuid);
            $this->findWidget($dashboard, $widgetUuid)->delete();
        });
    }

    /**
     * @return list<WidgetResultEntity>
     */
    public function computeDashboard(DashboardUserId $userId, DashboardUuid $dashboardUuid): array
    {
        return $this->computeWidgets($this->readableDashboard($userId, $dashboardUuid));
    }

    /**
     * @return list<WidgetResultEntity>
     */
    private function computeWidgets(Dashboard $dashboard): array
    {
        $widgets = $dashboard->widgets()->with($this->widgetRelations())->get();

        // source table 単位で行・列を 1 度だけ取得し、widget 間で再利用して N+1 を避ける。
        $rowsByTable = [];
        $columnsByTable = [];
        foreach ($widgets->pluck('source_table_id')->unique() as $tableId) {
            $rowsByTable[$tableId] = CustomRow::query()
                ->where('table_id', $tableId)
                ->with(['textValues.column', 'numberValues.column', 'booleanValues.column', 'dateValues.column', 'selectValues.column', 'selectValues.selectedOption'])
                ->orderBy('id')
                ->get()
                ->map(fn (CustomRow $row): array => ['row_uuid' => (string) $row->row_uuid, 'values' => $this->rowValues($row)])
                ->all();
            $columnsByTable[$tableId] = CustomColumn::query()
                ->where('table_id', $tableId)
                ->with('detail.type')
                ->orderBy('sort_order')->orderBy('id')
                ->get()
                ->map(static fn (CustomColumn $column): array => [
                    'column_uuid' => (string) $column->column_uuid,
                    'name' => $column->detail?->name,
                    'type' => $column->detail?->type?->code,
                ])
                ->all();
        }

        return $widgets
            ->map(fn (Widget $widget): WidgetResultEntity => $this->computeWidget($widget, $rowsByTable[$widget->source_table_id], $columnsByTable[$widget->source_table_id]))
            ->all();
    }

    /**
     * @param  list<array{row_uuid:string,values:array<string, mixed>}>  $rows
     * @param  list<array{column_uuid:string,name:string|null,type:string|null}>  $columns
     */
    private function computeWidget(Widget $widget, array $rows, array $columns): WidgetResultEntity
    {
        $typeCode = (string) $widget->type?->code;
        $rows = $this->applyWidgetFilters($widget, $rows);

        return match ($typeCode) {
            'kpi' => $this->computeKpiResult($widget, $typeCode, $rows),
            'table', 'list' => $this->computeRowsResult($widget, $typeCode, $rows, $columns),
            'bar', 'line', 'pie' => $this->computeGroupedResult($widget, $typeCode, $rows),
            default => new WidgetResultEntity(new WidgetUuid($widget->widget_uuid), new WidgetTypeValue($typeCode), $widget->title, null, null, null, null),
        };
    }

    /**
     * @param  list<array{row_uuid:string,values:array<string, mixed>}>  $rows
     */
    private function computeKpiResult(Widget $widget, string $typeCode, array $rows): WidgetResultEntity
    {
        $metricCode = (string) $widget->metric?->code;
        $value = null;

        if ($metricCode === 'count' || $metricCode === '') {
            $value = (float) count($rows);
        } elseif ($widget->valueColumn !== null) {
            $numbers = $this->numericColumnValues($rows, (string) $widget->valueColumn->column_uuid);
            $value = $this->aggregateNumbers($metricCode, $numbers);
        }

        return new WidgetResultEntity(new WidgetUuid($widget->widget_uuid), new WidgetTypeValue($typeCode), $widget->title, $value, null, null, null);
    }

    /**
     * @param  list<array{row_uuid:string,values:array<string, mixed>}>  $rows
     * @param  list<array{column_uuid:string,name:string|null,type:string|null}>  $columns
     */
    private function computeRowsResult(Widget $widget, string $typeCode, array $rows, array $columns): WidgetResultEntity
    {
        if ($widget->sort_column_id !== null) {
            $sortColumnUuid = (string) $widget->sortColumn?->column_uuid;
            usort($rows, fn (array $a, array $b): int => $this->compareValues($a['values'][$sortColumnUuid] ?? null, $b['values'][$sortColumnUuid] ?? null));

            if (($widget->sortDirection?->code) === 'desc') {
                $rows = array_reverse($rows);
            }
        }

        if ($widget->limit_count !== null) {
            $rows = array_slice($rows, 0, $widget->limit_count);
        }

        return new WidgetResultEntity(new WidgetUuid($widget->widget_uuid), new WidgetTypeValue($typeCode), $widget->title, null, $columns, $rows, null);
    }

    /**
     * @param  list<array{row_uuid:string,values:array<string, mixed>}>  $rows
     */
    private function computeGroupedResult(Widget $widget, string $typeCode, array $rows): WidgetResultEntity
    {
        $groupColumnUuid = (string) $widget->groupByColumn?->column_uuid;
        $valueColumnUuid = (string) $widget->valueColumn?->column_uuid;
        $metricCode = (string) $widget->metric?->code;

        /** @var array<string, array{count:int, values:list<float>}> $buckets */
        $buckets = [];

        foreach ($rows as $row) {
            $values = $row['values'];
            $label = $values[$groupColumnUuid] ?? null;
            if ($label === null) {
                continue;
            }
            $key = is_bool($label) ? ($label ? 'true' : 'false') : (string) $label;
            $buckets[$key] ??= ['count' => 0, 'values' => []];
            $buckets[$key]['count']++;
            $numeric = $values[$valueColumnUuid] ?? null;
            if (is_numeric($numeric)) {
                $buckets[$key]['values'][] = (float) $numeric;
            }
        }

        $groups = [];
        foreach ($buckets as $label => $bucket) {
            $groups[] = ['label' => (string) $label, 'value' => $this->aggregateBucket($metricCode, $bucket)];
        }

        usort($groups, static fn (array $a, array $b): int => ($b['value'] ?? 0.0) <=> ($a['value'] ?? 0.0));

        if ($widget->limit_count !== null) {
            $groups = array_slice($groups, 0, $widget->limit_count);
        }

        return new WidgetResultEntity(new WidgetUuid($widget->widget_uuid), new WidgetTypeValue($typeCode), $widget->title, null, null, null, $groups);
    }

    /**
     * @param  list<array{row_uuid:string,values:array<string, mixed>}>  $rows
     * @return list<float>
     */
    private function numericColumnValues(array $rows, string $columnUuid): array
    {
        $numbers = [];
        foreach ($rows as $row) {
            $value = $row['values'][$columnUuid] ?? null;
            if (is_numeric($value)) {
                $numbers[] = (float) $value;
            }
        }

        return $numbers;
    }

    /**
     * @param  list<float>  $numbers
     */
    private function aggregateNumbers(string $metricCode, array $numbers): ?float
    {
        $count = count($numbers);

        return match ($metricCode) {
            'sum' => array_sum($numbers),
            'avg' => $count > 0 ? array_sum($numbers) / $count : null,
            'min' => $count > 0 ? min($numbers) : null,
            'max' => $count > 0 ? max($numbers) : null,
            default => null,
        };
    }

    /**
     * @param  array{count:int, values:list<float>}  $bucket
     */
    private function aggregateBucket(string $metricCode, array $bucket): ?float
    {
        return match ($metricCode) {
            'sum', 'avg', 'min', 'max' => $this->aggregateNumbers($metricCode, $bucket['values']),
            default => (float) $bucket['count'],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function rowValues(CustomRow $row): array
    {
        $values = [];

        foreach ($row->textValues as $value) {
            $values[(string) $value->column->column_uuid] = $value->value;
        }
        foreach ($row->numberValues as $value) {
            $values[(string) $value->column->column_uuid] = (string) $value->value;
        }
        foreach ($row->booleanValues as $value) {
            $values[(string) $value->column->column_uuid] = (bool) $value->value;
        }
        foreach ($row->dateValues as $value) {
            $values[(string) $value->column->column_uuid] = is_string($value->value) ? $value->value : $value->value->format('Y-m-d');
        }
        foreach ($row->selectValues as $value) {
            $values[(string) $value->column->column_uuid] = $value->selectedOption?->option_uuid;
        }

        return $values;
    }

    private function compareValues(mixed $a, mixed $b): int
    {
        if (is_numeric($a) && is_numeric($b)) {
            return (float) $a <=> (float) $b;
        }

        return (string) $a <=> (string) $b;
    }

    private function writableDashboard(DashboardUserId $userId, DashboardUuid $dashboardUuid): Dashboard
    {
        return $this->dashboardForRoles($userId, $dashboardUuid, ['owner', 'editor']);
    }

    private function findWidget(Dashboard $dashboard, WidgetUuid $widgetUuid): Widget
    {
        $widget = $dashboard->widgets()->with($this->widgetRelations())->where('widget_uuid', $widgetUuid->getValue())->first();

        if (! $widget instanceof Widget) {
            throw WidgetNotFoundException::forUser();
        }

        return $widget;
    }

    /**
     * source table が dashboard owner からアクセス可能であることを検証して返す。
     */
    private function resolveSourceTable(Dashboard $dashboard, WidgetSourceTableUuid $sourceTableUuid): CustomTable
    {
        $ownerUserId = $this->ownerUserId($dashboard);

        $table = CustomTable::query()
            ->where('table_uuid', $sourceTableUuid->getValue())
            ->whereHas('members', static fn ($query) => $query->where('user_id', $ownerUserId))
            ->first();

        if (! $table instanceof CustomTable) {
            throw DashboardValidationException::inaccessibleSourceTable();
        }

        return $table;
    }

    private function resolveColumn(CustomTable $sourceTable, WidgetColumnUuid $columnUuid, string $field): CustomColumn
    {
        $column = CustomColumn::query()
            ->where('column_uuid', $columnUuid->getValue())
            ->where('table_id', $sourceTable->id)
            ->first();

        if (! $column instanceof CustomColumn) {
            throw DashboardValidationException::invalidWidgetColumn($field);
        }

        return $column;
    }

    private function resolveWidgetType(string $code): WidgetType
    {
        $type = WidgetType::query()->where('code', $code)->first();

        if (! $type instanceof WidgetType) {
            throw DashboardValidationException::invalidWidgetType();
        }

        return $type;
    }

    private function resolveWidgetMetric(string $code): WidgetMetric
    {
        $metric = WidgetMetric::query()->where('code', $code)->first();

        if (! $metric instanceof WidgetMetric) {
            throw DashboardValidationException::invalidWidgetMetric();
        }

        return $metric;
    }

    private function resolveSortDirection(string $code): SortDirection
    {
        $direction = SortDirection::query()->where('code', $code)->first();

        if (! $direction instanceof SortDirection) {
            throw DashboardValidationException::invalidWidgetSortDirection();
        }

        return $direction;
    }

    private function ownerUserId(Dashboard $dashboard): int
    {
        $ownerMember = $dashboard->members->first(static fn (DashboardMember $member): bool => $member->role?->code === 'owner');

        if (! $ownerMember instanceof DashboardMember) {
            throw DashboardNotFoundException::forUser();
        }

        return $ownerMember->user_id;
    }

    /**
     * @return list<string>
     */
    private function widgetRelations(): array
    {
        return ['sourceTable', 'type', 'metric', 'groupByColumn', 'valueColumn', 'sortColumn', 'sortDirection', 'filters.column', 'filters.operator'];
    }

    private function widgetPayload(Widget $widget): WidgetEntity
    {
        $filters = $widget->filters
            ->map(static fn (WidgetFilter $filter): WidgetFilterCriterion => new WidgetFilterCriterion(
                new WidgetColumnUuid((string) $filter->column?->column_uuid),
                (string) $filter->operator?->code,
                $filter->value,
                $filter->value_to,
            ))
            ->all();

        return new WidgetEntity(
            widgetUuid: new WidgetUuid($widget->widget_uuid),
            sourceTableUuid: new WidgetSourceTableUuid((string) $widget->sourceTable?->table_uuid),
            type: new WidgetTypeValue((string) $widget->type?->code),
            title: $widget->title,
            metric: $widget->metric === null ? null : new WidgetMetricValue((string) $widget->metric->code),
            groupByColumnUuid: $widget->groupByColumn === null ? null : new WidgetColumnUuid((string) $widget->groupByColumn->column_uuid),
            valueColumnUuid: $widget->valueColumn === null ? null : new WidgetColumnUuid((string) $widget->valueColumn->column_uuid),
            sortColumnUuid: $widget->sortColumn === null ? null : new WidgetColumnUuid((string) $widget->sortColumn->column_uuid),
            sortDirection: $widget->sortDirection === null ? null : new WidgetSortDirectionValue((string) $widget->sortDirection->code),
            limit: $widget->limit_count,
            position: $widget->position,
            filters: $filters,
            createdAt: $widget->created_at?->toISOString(),
            updatedAt: $widget->updated_at?->toISOString(),
        );
    }

    /**
     * @param  list<WidgetFilterInputDto>  $filters
     */
    private function persistWidgetFilters(Widget $widget, CustomTable $sourceTable, array $filters): void
    {
        foreach ($filters as $position => $filter) {
            $column = $this->resolveColumn($sourceTable, $filter->columnUuid, 'filters');
            $operator = $this->resolveFilterOperator($filter->operator);

            $widget->filters()->create([
                'column_id' => $column->id,
                'operator_id' => $operator->id,
                'value' => $filter->value,
                'value_to' => $filter->valueTo,
                'position' => $position,
            ]);
        }
    }

    private function resolveFilterOperator(string $code): FilterOperator
    {
        $operator = FilterOperator::query()->where('code', $code)->first();

        if (! $operator instanceof FilterOperator) {
            throw DashboardValidationException::invalidFilterOperator();
        }

        return $operator;
    }

    /**
     * @param  list<array{row_uuid:string,values:array<string, mixed>}>  $rows
     * @return list<array{row_uuid:string,values:array<string, mixed>}>
     */
    private function applyWidgetFilters(Widget $widget, array $rows): array
    {
        foreach ($widget->filters as $filter) {
            $columnUuid = (string) $filter->column?->column_uuid;
            $operator = (string) $filter->operator?->code;
            $rows = array_values(array_filter(
                $rows,
                fn (array $row): bool => $this->evaluateFilter($row['values'][$columnUuid] ?? null, $operator, $filter->value, $filter->value_to),
            ));
        }

        return $rows;
    }

    private function evaluateFilter(mixed $rowValue, string $operator, ?string $value, ?string $valueTo): bool
    {
        $empty = $rowValue === null || $rowValue === '';

        return match ($operator) {
            'equals' => (string) $rowValue === (string) $value,
            'not_equals' => (string) $rowValue !== (string) $value,
            'contains' => $value !== null && str_contains((string) $rowValue, $value),
            'starts_with' => $value !== null && str_starts_with((string) $rowValue, $value),
            'gt' => is_numeric($rowValue) && is_numeric($value) && (float) $rowValue > (float) $value,
            'gte' => is_numeric($rowValue) && is_numeric($value) && (float) $rowValue >= (float) $value,
            'lt' => is_numeric($rowValue) && is_numeric($value) && (float) $rowValue < (float) $value,
            'lte' => is_numeric($rowValue) && is_numeric($value) && (float) $rowValue <= (float) $value,
            'between' => is_numeric($rowValue) && is_numeric($value) && is_numeric($valueTo) && (float) $rowValue >= (float) $value && (float) $rowValue <= (float) $valueTo,
            'before' => ! $empty && $value !== null && (string) $rowValue < $value,
            'after' => ! $empty && $value !== null && (string) $rowValue > $value,
            'is_empty' => $empty,
            'is_not_empty' => ! $empty,
            'is_true' => $rowValue === true,
            'is_false' => $rowValue === false,
            default => true,
        };
    }

    private function ownedDashboard(DashboardUserId $userId, DashboardUuid $dashboardUuid): Dashboard
    {
        return $this->dashboardForRoles($userId, $dashboardUuid, ['owner']);
    }

    private function readableDashboard(DashboardUserId $userId, DashboardUuid $dashboardUuid): Dashboard
    {
        return $this->dashboardForRoles($userId, $dashboardUuid, ['owner', 'editor', 'viewer']);
    }

    /**
     * @param  list<string>  $roles
     */
    private function dashboardForRoles(DashboardUserId $userId, DashboardUuid $dashboardUuid, array $roles): Dashboard
    {
        $dashboard = Dashboard::query()
            ->with(['detail', 'visibility', 'members.role', 'members.user'])
            ->where('dashboard_uuid', $dashboardUuid->getValue())
            ->whereHas('members', static fn ($query) => $query
                ->where('user_id', $userId->getValue())
                ->whereHas('role', static fn ($roleQuery) => $roleQuery->whereIn('code', $roles)))
            ->first();

        if (! $dashboard instanceof Dashboard) {
            throw DashboardNotFoundException::forUser();
        }

        return $dashboard;
    }

    private function memberRole(string $code): DashboardMemberRole
    {
        $role = DashboardMemberRole::query()->where('code', $code)->first();

        if (! $role instanceof DashboardMemberRole) {
            throw DashboardValidationException::invalidMemberRole();
        }

        return $role;
    }

    private function visibility(string $code): DashboardVisibility
    {
        $visibility = DashboardVisibility::query()->where('code', $code)->first();

        if (! $visibility instanceof DashboardVisibility) {
            throw DashboardValidationException::invalidVisibility();
        }

        return $visibility;
    }

    private function transferOwner(Dashboard $dashboard, int $nextOwnerUserId): void
    {
        $editorRole = $this->memberRole('editor');
        $ownerRole = $this->memberRole('owner');

        $dashboard->members()->whereHas('role', static fn ($query) => $query->where('code', 'owner'))
            ->update(['role_id' => $editorRole->id]);

        $dashboard->members()->updateOrCreate(
            ['user_id' => $nextOwnerUserId],
            ['role_id' => $ownerRole->id],
        );
    }

    private function dashboardPayload(Dashboard $dashboard, DashboardUserId $userId): DashboardEntity
    {
        $members = $dashboard->members;
        $currentMember = $members->first(static fn (DashboardMember $member): bool => $member->user_id === $userId->getValue());

        return new DashboardEntity(
            dashboardUuid: new DashboardUuid($dashboard->dashboard_uuid),
            name: $dashboard->detail?->name,
            description: $dashboard->detail?->description,
            visibility: new DashboardVisibilityValue((string) $dashboard->visibility?->code),
            role: new DashboardMemberRoleValue((string) $currentMember?->role?->code),
            owner: $this->ownerOf($dashboard),
            shareToken: $dashboard->share_token === null ? null : new DashboardShareToken($dashboard->share_token),
            createdAt: $dashboard->created_at?->toISOString(),
            updatedAt: $dashboard->updated_at?->toISOString(),
        );
    }

    public function getPublicDashboard(DashboardShareToken $shareToken): DashboardEntity
    {
        $dashboard = $this->publicDashboard($shareToken);

        return new DashboardEntity(
            dashboardUuid: new DashboardUuid($dashboard->dashboard_uuid),
            name: $dashboard->detail?->name,
            description: $dashboard->detail?->description,
            visibility: new DashboardVisibilityValue((string) $dashboard->visibility?->code),
            role: new DashboardMemberRoleValue('viewer'),
            owner: $this->ownerOf($dashboard),
            shareToken: $dashboard->share_token === null ? null : new DashboardShareToken($dashboard->share_token),
            createdAt: $dashboard->created_at?->toISOString(),
            updatedAt: $dashboard->updated_at?->toISOString(),
        );
    }

    /**
     * @return list<WidgetResultEntity>
     */
    public function computePublicDashboard(DashboardShareToken $shareToken): array
    {
        return $this->computeWidgets($this->publicDashboard($shareToken));
    }

    /**
     * share_token と公開 visibility（unlisted / public）で dashboard を解決する。未認証アクセス用。
     */
    private function publicDashboard(DashboardShareToken $shareToken): Dashboard
    {
        $dashboard = Dashboard::query()
            ->with(['detail', 'visibility', 'members.role', 'members.user'])
            ->where('share_token', $shareToken->getValue())
            ->whereHas('visibility', static fn ($query) => $query->whereIn('code', ['unlisted', 'public']))
            ->first();

        if (! $dashboard instanceof Dashboard) {
            throw DashboardNotFoundException::forUser();
        }

        return $dashboard;
    }

    private function overviewPayload(Dashboard $dashboard, DashboardUserId $userId): DashboardOverviewEntity
    {
        $members = $dashboard->members;
        $currentMember = $members->first(static fn (DashboardMember $member): bool => $member->user_id === $userId->getValue());

        return new DashboardOverviewEntity(
            dashboardUuid: new DashboardUuid($dashboard->dashboard_uuid),
            name: $dashboard->detail?->name,
            description: $dashboard->detail?->description,
            visibility: new DashboardVisibilityValue((string) $dashboard->visibility?->code),
            role: new DashboardMemberRoleValue((string) $currentMember?->role?->code),
            owner: $this->ownerOf($dashboard),
            memberCount: $members->count(),
            createdAt: $dashboard->created_at?->toISOString(),
            updatedAt: $dashboard->updated_at?->toISOString(),
        );
    }

    private function ownerOf(Dashboard $dashboard): ?DashboardOwner
    {
        $ownerMember = $dashboard->members->first(static fn (DashboardMember $member): bool => $member->role?->code === 'owner');

        if (! $ownerMember instanceof DashboardMember || ! $ownerMember->user instanceof User) {
            return null;
        }

        return new DashboardOwner(
            new DashboardMemberUserUuid((string) $ownerMember->user->user_uuid),
            $ownerMember->user->name,
            $ownerMember->user->email,
        );
    }

    private function memberPayload(DashboardMember $member): DashboardMemberEntity
    {
        return new DashboardMemberEntity(
            new DashboardMemberUserUuid((string) $member->user?->user_uuid),
            new DashboardMemberRoleValue((string) $member->role?->code),
        );
    }
}
