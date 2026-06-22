<?php

namespace Tests\Feature\Contract;

use App\Models\User;
use Database\Seeders\CustomTableMasterSeeder;
use Database\Seeders\DashboardMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Spectator\Spectator;
use Tests\TestCase;

final class WidgetContractTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomTableMasterSeeder::class);
        $this->seed(DashboardMasterSeeder::class);
        Artisan::call('l5-swagger:generate');
        Spectator::using('api-docs.json');
    }

    /**
     * 何をtestしているか: widget の作成・一覧・更新・削除 response が OpenAPI contract と一致することを確認する。
     * どの仕様をtestしているか: widget 定義 endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_widget_crud_responses_match_openapi_contract(): void
    {
        $owner = User::factory()->create();

        $dashboard = $this->actingAs($owner)
            ->postJson('/api/dashboards', ['name' => 'Contract Dashboard'])
            ->assertCreated()
            ->json('data.dashboard');

        $table = $this->actingAs($owner)
            ->postJson('/api/custom-tables', ['name' => 'Contract Table'])
            ->assertCreated()
            ->json('data.custom_table');

        $widget = $this->actingAs($owner)
            ->postJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets", [
                'source_table_uuid' => $table['table_uuid'],
                'type' => 'kpi',
                'metric' => 'count',
            ])
            ->assertCreated()
            ->assertValidResponse(201)
            ->json('data.widget');

        $this->actingAs($owner)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets")
            ->assertOk()
            ->assertValidResponse(200);

        $this->actingAs($owner)
            ->patchJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets/{$widget['widget_uuid']}", ['title' => '件数'])
            ->assertOk()
            ->assertValidResponse(200);

        $this->actingAs($owner)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/data")
            ->assertOk()
            ->assertValidResponse(200);

        $this->actingAs($owner)
            ->deleteJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets/{$widget['widget_uuid']}")
            ->assertNoContent()
            ->assertValidResponse(204);
    }
}
