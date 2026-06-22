<?php

namespace Tests\Feature\Contract;

use App\Models\User;
use Database\Seeders\DashboardMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Spectator\Spectator;
use Tests\TestCase;

final class DashboardContractTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Contract test のため master data と OpenAPI document を準備する。
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DashboardMasterSeeder::class);
        Artisan::call('l5-swagger:generate');
        Spectator::using('api-docs.json');
    }

    /**
     * 何をtestしているか: dashboard の作成・一覧・詳細・更新・削除 response が OpenAPI contract と一致することを確認する。
     * どの仕様をtestしているか: dashboard CRUD endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_dashboard_crud_responses_match_openapi_contract(): void
    {
        $owner = User::factory()->create();

        $dashboard = $this->actingAs($owner)
            ->postJson('/api/dashboards', ['name' => 'Contract Dashboard'])
            ->assertCreated()
            ->assertValidResponse(201)
            ->json('data.dashboard');

        $this->actingAs($owner)->getJson('/api/dashboards')->assertOk()->assertValidResponse(200);
        $this->actingAs($owner)->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}")->assertOk()->assertValidResponse(200);

        $this->actingAs($owner)
            ->patchJson("/api/dashboards/{$dashboard['dashboard_uuid']}", ['visibility' => 'public'])
            ->assertOk()
            ->assertValidResponse(200);

        $this->actingAs($owner)
            ->deleteJson("/api/dashboards/{$dashboard['dashboard_uuid']}")
            ->assertNoContent()
            ->assertValidResponse(204);
    }

    /**
     * 何をtestしているか: dashboard member の一覧・追加・更新・削除 response が OpenAPI contract と一致することを確認する。
     * どの仕様をtestしているか: dashboard 共有 endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_dashboard_member_responses_match_openapi_contract(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $dashboard = $this->actingAs($owner)
            ->postJson('/api/dashboards', ['name' => 'Shared Dashboard'])
            ->assertCreated()
            ->json('data.dashboard');

        $this->actingAs($owner)
            ->postJson("/api/dashboards/{$dashboard['dashboard_uuid']}/members", ['user_uuid' => $member->user_uuid, 'role' => 'viewer'])
            ->assertOk()
            ->assertValidResponse(200);

        $this->actingAs($owner)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/members")
            ->assertOk()
            ->assertValidResponse(200);

        $this->actingAs($owner)
            ->patchJson("/api/dashboards/{$dashboard['dashboard_uuid']}/members", ['user_uuid' => $member->user_uuid, 'role' => 'editor'])
            ->assertOk()
            ->assertValidResponse(200);

        $this->actingAs($owner)
            ->deleteJson("/api/dashboards/{$dashboard['dashboard_uuid']}/members/{$member->user_uuid}")
            ->assertNoContent()
            ->assertValidResponse(204);
    }

    /**
     * 何をtテしているか: 公開ダッシュボードの未認証 endpoint の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: public dashboard / data endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_public_dashboard_responses_match_openapi_contract(): void
    {
        $owner = User::factory()->create();
        $dashboard = $this->actingAs($owner)
            ->postJson('/api/dashboards', ['name' => 'Public Contract', 'visibility' => 'public'])
            ->assertCreated()
            ->json('data.dashboard');

        $this->getJson("/api/public/dashboards/{$dashboard['share_token']}")->assertOk()->assertValidResponse(200);
        $this->getJson("/api/public/dashboards/{$dashboard['share_token']}/data")->assertOk()->assertValidResponse(200);
    }
}
