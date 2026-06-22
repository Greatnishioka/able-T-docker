<?php

namespace Tests\Feature\Dashboards;

use App\Models\User;
use Database\Seeders\CustomTableMasterSeeder;
use Database\Seeders\DashboardMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PublicDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomTableMasterSeeder::class);
        $this->seed(DashboardMasterSeeder::class);
    }

    /**
     * 何をtテしているか: public ダッシュボードが share_token で未認証アクセスでき、owner 権限で計算した結果を返すことを確認する。
     * どの仕様をtテしているか: visibility=public/unlisted の dashboard は share_token + 未認証エンドポイントで公開され、owner のデータで集計される regression を検知する。
     */
    public function test_public_dashboard_is_accessible_by_share_token(): void
    {
        $owner = User::factory()->create();
        $dashboard = $this->actingAs($owner)
            ->postJson('/api/dashboards', ['name' => '公開ダッシュボード', 'visibility' => 'public'])
            ->assertCreated()
            ->json('data.dashboard');

        $token = $dashboard['share_token'];
        $this->assertIsString($token);
        $this->assertNotEmpty($token);

        $table = $this->actingAs($owner)->postJson('/api/custom-tables', ['name' => 'T'])->assertCreated()->json('data.custom_table');
        $this->actingAs($owner)->postJson("/api/custom-tables/{$table['table_uuid']}/rows", ['values' => []])->assertCreated();
        $this->actingAs($owner)->postJson("/api/custom-tables/{$table['table_uuid']}/rows", ['values' => []])->assertCreated();
        $this->actingAs($owner)->postJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets", [
            'source_table_uuid' => $table['table_uuid'], 'type' => 'kpi', 'metric' => 'count',
        ])->assertCreated();

        // 未認証でアクセス
        $this->getJson("/api/public/dashboards/{$token}")
            ->assertOk()
            ->assertJsonPath('data.dashboard.name', '公開ダッシュボード')
            ->assertJsonPath('data.dashboard.visibility', 'public')
            ->assertJsonMissingPath('data.dashboard.id');

        $value = $this->getJson("/api/public/dashboards/{$token}/data")
            ->assertOk()
            ->json('data.widgets.0.result.value');

        $this->assertEquals(2, $value);
    }

    /**
     * 何をtテしているか: private ダッシュボードの share_token では public エンドポイントにアクセスできないことを確認する。
     * どの仕様をtテしているか: visibility が private/restricted/internal の dashboard は未認証 public エンドポイントから秘匿される regression を検知する。
     */
    public function test_private_dashboard_token_is_not_publicly_accessible(): void
    {
        $owner = User::factory()->create();
        $dashboard = $this->actingAs($owner)
            ->postJson('/api/dashboards', ['name' => '非公開', 'visibility' => 'private'])
            ->assertCreated()
            ->json('data.dashboard');

        $this->getJson("/api/public/dashboards/{$dashboard['share_token']}")->assertNotFound();
        $this->getJson("/api/public/dashboards/{$dashboard['share_token']}/data")->assertNotFound();
    }

    /**
     * 何をtテしているか: 存在しない share_token が 404 になることを確認する。
     * どの仕様をtテしているか: 無効な token を not found として扱う regression を検知する。
     */
    public function test_unknown_share_token_is_not_found(): void
    {
        $this->getJson('/api/public/dashboards/unknown-token-value')->assertNotFound();
    }
}
