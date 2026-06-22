<?php

namespace Tests\Unit\Infrastructure\CustomTables;

use App\Application\CustomTables\Dto\SearchCustomRowFilterInputDto;
use App\Domain\CustomTables\Exception\CustomTableValidationException;
use App\Domain\CustomTables\ValueObject\CustomColumnId;
use App\Domain\CustomTables\ValueObject\SearchCondition\NumberBetweenCondition;
use App\Domain\CustomTables\ValueObject\SearchValues\NumberRangeSearchValue;
use App\Infrastructure\CustomTables\EloquentCustomRowSearchCompiler;
use App\Models\CustomColumn;
use App\Models\CustomColumnType;
use App\Models\CustomTable;
use Database\Seeders\CustomTableMasterSeeder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class EloquentCustomRowSearchCompilerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomTableMasterSeeder::class);
    }

    /**
     * compiler が number between filter を typed condition に変換する仕様を確認する。
     * raw value が query builder へ流れず、column id と NumberRangeSearchValue に narrow される regression を検知する。
     */
    public function test_compile_filter_converts_number_between_to_typed_condition(): void
    {
        $column = $this->createColumn('00000000-0000-0000-0000-000000000001', 'number');
        $filter = SearchCustomRowFilterInputDto::fromValidated([
            'column_uuid' => '00000000-0000-0000-0000-000000000001',
            'operator' => 'between',
            'value' => ['from' => '10', 'to' => 20],
        ]);

        $condition = (new EloquentCustomRowSearchCompiler)->compileFilter($this->columns($column), $filter, 0);

        $this->assertInstanceOf(NumberBetweenCondition::class, $condition);
        $this->assertTrue($condition->columnId->equals(new CustomColumnId($column->id)));
        $this->assertInstanceOf(NumberRangeSearchValue::class, $condition->value);
        $this->assertSame(10.0, $condition->value->from);
        $this->assertSame(20.0, $condition->value->to);
    }

    /**
     * compiler が column type に対応しない operator を Domain validation 例外に変換する仕様を確認する。
     * Application / Domain 層を Laravel ValidationException に依存させない regression を検知する。
     */
    public function test_compile_filter_rejects_operator_that_does_not_match_column_type(): void
    {
        $column = $this->createColumn('00000000-0000-0000-0000-000000000002', 'text');
        $filter = SearchCustomRowFilterInputDto::fromValidated([
            'column_uuid' => '00000000-0000-0000-0000-000000000002',
            'operator' => 'between',
            'value' => ['from' => 'a', 'to' => 'z'],
        ]);

        try {
            (new EloquentCustomRowSearchCompiler)->compileFilter($this->columns($column), $filter, 0);
            $this->fail('Expected CustomTableValidationException was not thrown.');
        } catch (CustomTableValidationException $e) {
            $this->assertSame('filters.0.operator', $e->field);
        }
    }

    private function createColumn(string $uuid, string $type): CustomColumn
    {
        $table = CustomTable::query()->create(['table_uuid' => fake()->uuid()]);
        $columnType = CustomColumnType::query()->where('code', $type)->firstOrFail();
        $column = $table->columns()->create([
            'column_uuid' => $uuid,
            'sort_order' => 1,
            'is_required' => false,
        ]);
        $column->detail()->create([
            'column_type_id' => $columnType->id,
            'name' => $uuid,
            'default_value' => null,
        ]);

        return $column->load(['detail.type', 'options']);
    }

    /**
     * @return EloquentCollection<array-key, CustomColumn>
     */
    private function columns(CustomColumn $column): EloquentCollection
    {
        return new EloquentCollection([$column->column_uuid => $column]);
    }
}
