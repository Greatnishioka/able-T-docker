<?php

namespace Tests\Feature\Dashboards;

use App\Models\User;
use Database\Seeders\CustomTableMasterSeeder;
use Database\Seeders\DashboardMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WidgetFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomTableMasterSeeder::class);
        $this->seed(DashboardMasterSeeder::class);
    }

    /**
     * 何をtestしているか: widget filter が集計対象の行を絞り込むことを確認する。
     * どの仕様をtテしているか: widget は filter（特定カラム=値、数値の閾値など）で行を絞り込んでから集計する regression を検知する。
     */
    public function test_widget_filters_restrict_aggregated_rows(): void
    {
        $owner = User::factory()->create();
        $dashboard = $this->createDashboard($owner);
        $table = $this->createTable($owner);
        $category = $this->createColumn($owner, $table['table_uuid'], ['name' => 'Category', 'type' => 'text']);
        $amount = $this->createColumn($owner, $table['table_uuid'], ['name' => 'Amount', 'type' => 'number']);
        $this->createRow($owner, $table['table_uuid'], [$category['column_uuid'] => 'X', $amount['column_uuid'] => 100]);
        $this->createRow($owner, $table['table_uuid'], [$category['column_uuid'] => 'X', $amount['column_uuid'] => 200]);
        $this->createRow($owner, $table['table_uuid'], [$category['column_uuid'] => 'Y', $amount['column_uuid'] => 300]);

        $countWidget = $this->createWidget($owner, $dashboard['dashboard_uuid'], [
            'source_table_uuid' => $table['table_uuid'], 'type' => 'kpi', 'metric' => 'count',
            'filters' => [['column_uuid' => $category['column_uuid'], 'operator' => 'equals', 'value' => 'X']],
        ]);
        $this->assertCount(1, $countWidget['filters']);
        $this->assertSame('equals', $countWidget['filters'][0]['operator']);

        $sumWidget = $this->createWidget($owner, $dashboard['dashboard_uuid'], [
            'source_table_uuid' => $table['table_uuid'], 'type' => 'kpi', 'metric' => 'sum',
            'value_column_uuid' => $amount['column_uuid'],
            'filters' => [['column_uuid' => $amount['column_uuid'], 'operator' => 'gte', 'value' => '200']],
        ]);

        /** @var list<array{widget_uuid:string,result:array{value:float}}> $rows */
        $rows = $this->actingAs($owner)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/data")
            ->assertOk()
            ->json('data.widgets');
        $widgets = collect($rows)->keyBy('widget_uuid');

        $this->assertEquals(2, $widgets[$countWidget['widget_uuid']]['result']['value']);
        $this->assertEquals(500, $widgets[$sumWidget['widget_uuid']]['result']['value']);
    }

    /**
     * 何をtテしているか: widget filter の column が source table に属さない場合に validation error になることを確認する。
     * どの仕様をtテしているか: filter の対象 column は source table 所属のみ許可する regression を検知する。
     */
    public function test_widget_filter_validation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $dashboard = $this->createDashboard($owner);
        $table = $this->createTable($owner);
        $foreignTable = $this->createTable($other);
        $foreignColumn = $this->createColumn($other, $foreignTable['table_uuid'], ['name' => 'X', 'type' => 'text']);

        $this->actingAs($owner)
            ->postJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets", [
                'source_table_uuid' => $table['table_uuid'],
                'type' => 'table',
                'filters' => [['column_uuid' => $foreignColumn['column_uuid'], 'operator' => 'equals', 'value' => 'X']],
            ])
            ->assertUnprocessable();
    }

    /**
     * @return array{dashboard_uuid:string}
     */
    private function createDashboard(User $user): array
    {
        /** @var array{dashboard_uuid:string} $dashboard */
        $dashboard = $this->actingAs($user)->postJson('/api/dashboards', ['name' => 'Filter Dashboard'])->assertCreated()->json('data.dashboard');

        return $dashboard;
    }

    /**
     * @return array{table_uuid:string}
     */
    private function createTable(User $user): array
    {
        /** @var array{table_uuid:string} $table */
        $table = $this->actingAs($user)->postJson('/api/custom-tables', ['name' => 'Filter Table'])->assertCreated()->json('data.custom_table');

        return $table;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{column_uuid:string}
     */
    private function createColumn(User $user, string $tableUuid, array $payload): array
    {
        /** @var array{column_uuid:string} $column */
        $column = $this->actingAs($user)->postJson("/api/custom-tables/{$tableUuid}/columns", $payload)->assertCreated()->json('data.custom_column');

        return $column;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function createRow(User $user, string $tableUuid, array $values): void
    {
        $this->actingAs($user)->postJson("/api/custom-tables/{$tableUuid}/rows", ['values' => $values])->assertCreated();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{widget_uuid:string,filters:list<array{operator:string}>}
     */
    private function createWidget(User $user, string $dashboardUuid, array $payload): array
    {
        /** @var array{widget_uuid:string,filters:list<array{operator:string}>} $widget */
        $widget = $this->actingAs($user)->postJson("/api/dashboards/{$dashboardUuid}/widgets", $payload)->assertCreated()->json('data.widget');

        return $widget;
    }
}
