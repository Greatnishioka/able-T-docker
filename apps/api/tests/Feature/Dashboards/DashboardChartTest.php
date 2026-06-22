<?php

namespace Tests\Feature\Dashboards;

use App\Models\User;
use Database\Seeders\CustomTableMasterSeeder;
use Database\Seeders\DashboardMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DashboardChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomTableMasterSeeder::class);
        $this->seed(DashboardMasterSeeder::class);
    }

    /**
     * 何をtestしているか: bar widget が group by 列で集計した結果（count / sum）を返すことを確認する。
     * どの仕様をtestしているか: チャート系 widget が group by 列ごとにメトリクスを集計し groups を返す regression を検知する。
     */
    public function test_bar_widget_groups_by_column_and_aggregates(): void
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
            'source_table_uuid' => $table['table_uuid'], 'type' => 'bar', 'metric' => 'count',
            'group_by_column_uuid' => $category['column_uuid'],
        ]);
        $sumWidget = $this->createWidget($owner, $dashboard['dashboard_uuid'], [
            'source_table_uuid' => $table['table_uuid'], 'type' => 'bar', 'metric' => 'sum',
            'group_by_column_uuid' => $category['column_uuid'], 'value_column_uuid' => $amount['column_uuid'],
        ]);

        /** @var list<array{widget_uuid:string,result:array{groups:list<array{label:string,value:float}>}}> $rows */
        $rows = $this->actingAs($owner)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/data")
            ->assertOk()
            ->json('data.widgets');
        $widgets = collect($rows)->keyBy('widget_uuid');

        $countGroups = collect($widgets[$countWidget['widget_uuid']]['result']['groups'])->keyBy('label');
        $this->assertEquals(2, $countGroups['X']['value']);
        $this->assertEquals(1, $countGroups['Y']['value']);

        $sumGroups = collect($widgets[$sumWidget['widget_uuid']]['result']['groups'])->keyBy('label');
        $this->assertEquals(300, $sumGroups['X']['value']);
        $this->assertEquals(300, $sumGroups['Y']['value']);
    }

    /**
     * @return array{dashboard_uuid:string}
     */
    private function createDashboard(User $user): array
    {
        /** @var array{dashboard_uuid:string} $dashboard */
        $dashboard = $this->actingAs($user)->postJson('/api/dashboards', ['name' => 'Chart Dashboard'])->assertCreated()->json('data.dashboard');

        return $dashboard;
    }

    /**
     * @return array{table_uuid:string}
     */
    private function createTable(User $user): array
    {
        /** @var array{table_uuid:string} $table */
        $table = $this->actingAs($user)->postJson('/api/custom-tables', ['name' => 'Chart Table'])->assertCreated()->json('data.custom_table');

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
     * @return array{widget_uuid:string}
     */
    private function createWidget(User $user, string $dashboardUuid, array $payload): array
    {
        /** @var array{widget_uuid:string} $widget */
        $widget = $this->actingAs($user)->postJson("/api/dashboards/{$dashboardUuid}/widgets", $payload)->assertCreated()->json('data.widget');

        return $widget;
    }
}
