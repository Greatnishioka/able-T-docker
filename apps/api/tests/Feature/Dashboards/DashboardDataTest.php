<?php

namespace Tests\Feature\Dashboards;

use App\Models\User;
use Database\Seeders\CustomTableMasterSeeder;
use Database\Seeders\DashboardMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DashboardDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomTableMasterSeeder::class);
        $this->seed(DashboardMasterSeeder::class);
    }

    /**
     * 何をtestしているか: kpi(count/sum) と table widget が owner のデータをライブ集計して返すことを確認する。
     * どの仕様をtestしているか: GET /dashboards/{uuid}/data が EAV を集計し、widget 種別ごとの result を返す regression を検知する。
     */
    public function test_dashboard_data_computes_kpi_and_table_results(): void
    {
        $owner = User::factory()->create();
        $dashboard = $this->createDashboard($owner);
        $table = $this->createTable($owner);
        $amount = $this->createColumn($owner, $table['table_uuid'], ['name' => 'Amount', 'type' => 'number']);
        $this->createRow($owner, $table['table_uuid'], [$amount['column_uuid'] => 100]);
        $this->createRow($owner, $table['table_uuid'], [$amount['column_uuid'] => 200]);
        $this->createRow($owner, $table['table_uuid'], [$amount['column_uuid'] => 300]);

        $countWidget = $this->createWidget($owner, $dashboard['dashboard_uuid'], [
            'source_table_uuid' => $table['table_uuid'], 'type' => 'kpi', 'metric' => 'count', 'title' => '件数',
        ]);
        $sumWidget = $this->createWidget($owner, $dashboard['dashboard_uuid'], [
            'source_table_uuid' => $table['table_uuid'], 'type' => 'kpi', 'metric' => 'sum',
            'value_column_uuid' => $amount['column_uuid'], 'title' => '合計',
        ]);
        $tableWidget = $this->createWidget($owner, $dashboard['dashboard_uuid'], [
            'source_table_uuid' => $table['table_uuid'], 'type' => 'table',
        ]);

        /** @var list<array{widget_uuid:string,result:array<string, mixed>}> $rows */
        $rows = $this->actingAs($owner)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/data")
            ->assertOk()
            ->json('data.widgets');
        $widgets = collect($rows)->keyBy('widget_uuid');

        $this->assertEquals(3, $widgets[$countWidget['widget_uuid']]['result']['value']);
        $this->assertEquals(600, $widgets[$sumWidget['widget_uuid']]['result']['value']);

        $tableResult = $widgets[$tableWidget['widget_uuid']]['result'];
        $this->assertCount(1, $tableResult['columns']);
        $this->assertSame('Amount', $tableResult['columns'][0]['name']);
        $this->assertSame('number', $tableResult['columns'][0]['type']);
        $this->assertCount(3, $tableResult['rows']);
    }

    /**
     * 何をtestしているか: sort + limit を持つ list widget が上位 N 行を返すことを確認する。
     * どの仕様をtestしているか: 指定列で並べ替えて上限件数に絞る「上位N」表示の regression を検知する。
     */
    public function test_list_widget_applies_sort_and_limit(): void
    {
        $owner = User::factory()->create();
        $dashboard = $this->createDashboard($owner);
        $table = $this->createTable($owner);
        $amount = $this->createColumn($owner, $table['table_uuid'], ['name' => 'Amount', 'type' => 'number']);
        foreach ([100, 300, 200] as $value) {
            $this->createRow($owner, $table['table_uuid'], [$amount['column_uuid'] => $value]);
        }

        $widget = $this->createWidget($owner, $dashboard['dashboard_uuid'], [
            'source_table_uuid' => $table['table_uuid'], 'type' => 'list',
            'sort_column_uuid' => $amount['column_uuid'], 'sort_direction' => 'desc', 'limit' => 2,
        ]);

        /** @var list<array{widget_uuid:string,result:array<string, mixed>}> $rows */
        $rows = $this->actingAs($owner)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/data")
            ->assertOk()
            ->json('data.widgets');
        /** @var array{rows:list<array{values:array<string, mixed>}>} $result */
        $result = collect($rows)->firstWhere('widget_uuid', $widget['widget_uuid'])['result'];

        $this->assertCount(2, $result['rows']);
        $this->assertSame('300.000000', $result['rows'][0]['values'][$amount['column_uuid']]);
        $this->assertSame('200.000000', $result['rows'][1]['values'][$amount['column_uuid']]);
    }

    /**
     * 何をtestしているか: source table にアクセス権のない viewer でも owner 権限で計算された結果を閲覧できることを確認する。
     * どの仕様をtステしているか: dashboard は owner のデータアクセス権で集計して member に公開する BI 型データ境界の regression を検知する。
     */
    public function test_viewer_sees_owner_computed_data_without_table_access(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $dashboard = $this->createDashboard($owner);
        $table = $this->createTable($owner);
        $this->createColumn($owner, $table['table_uuid'], ['name' => 'Amount', 'type' => 'number']);
        $this->createRow($owner, $table['table_uuid'], []);
        $this->createWidget($owner, $dashboard['dashboard_uuid'], [
            'source_table_uuid' => $table['table_uuid'], 'type' => 'kpi', 'metric' => 'count',
        ]);
        $this->actingAs($owner)
            ->postJson("/api/dashboards/{$dashboard['dashboard_uuid']}/members", ['user_uuid' => $viewer->user_uuid, 'role' => 'viewer'])
            ->assertOk();

        // viewer は source table の member ではないが、owner 計算の結果を閲覧できる。
        $this->actingAs($viewer)
            ->getJson("/api/custom-tables/{$table['table_uuid']}")
            ->assertNotFound();

        /** @var list<array{result:array{value:mixed}}> $rows */
        $rows = $this->actingAs($viewer)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/data")
            ->assertOk()
            ->json('data.widgets');
        $value = collect($rows)->first()['result']['value'];

        $this->assertEquals(1, $value);
    }

    /**
     * @return array{dashboard_uuid:string}
     */
    private function createDashboard(User $user): array
    {
        /** @var array{dashboard_uuid:string} $dashboard */
        $dashboard = $this->actingAs($user)->postJson('/api/dashboards', ['name' => 'Data Dashboard'])->assertCreated()->json('data.dashboard');

        return $dashboard;
    }

    /**
     * @return array{table_uuid:string}
     */
    private function createTable(User $user): array
    {
        /** @var array{table_uuid:string} $table */
        $table = $this->actingAs($user)->postJson('/api/custom-tables', ['name' => 'Data Table'])->assertCreated()->json('data.custom_table');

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
