<?php

namespace Tests\Feature\Dashboards;

use App\Models\User;
use Database\Seeders\CustomTableMasterSeeder;
use Database\Seeders\DashboardMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WidgetApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomTableMasterSeeder::class);
        $this->seed(DashboardMasterSeeder::class);
    }

    /**
     * 何をtestしているか: owner が widget を作成・一覧・更新・削除できることを確認する。
     * どの仕様をtestしているか: widget 定義 CRUD が公開識別子 widget_uuid / *_uuid で行われ、source table と集計設定を保持する regression を検知する。
     */
    public function test_owner_can_create_list_update_and_delete_widget(): void
    {
        $owner = User::factory()->create();
        $dashboard = $this->createDashboard($owner);
        $table = $this->createTable($owner);
        $amount = $this->createColumn($owner, $table['table_uuid'], ['name' => 'Amount', 'type' => 'number']);

        $widget = $this->actingAs($owner)
            ->postJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets", [
                'source_table_uuid' => $table['table_uuid'],
                'type' => 'kpi',
                'metric' => 'sum',
                'value_column_uuid' => $amount['column_uuid'],
                'title' => '売上合計',
            ])
            ->assertCreated()
            ->assertJsonPath('data.widget.type', 'kpi')
            ->assertJsonPath('data.widget.metric', 'sum')
            ->assertJsonPath('data.widget.source_table_uuid', $table['table_uuid'])
            ->assertJsonPath('data.widget.value_column_uuid', $amount['column_uuid'])
            ->assertJsonMissingPath('data.widget.id')
            ->json('data.widget');

        $this->assertIsString($widget['widget_uuid']);

        $this->actingAs($owner)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets")
            ->assertOk()
            ->assertJsonPath('data.widgets.0.widget_uuid', $widget['widget_uuid'])
            ->assertJsonMissingPath('data.widgets.0.id');

        $this->actingAs($owner)
            ->patchJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets/{$widget['widget_uuid']}", [
                'title' => '総売上',
                'limit' => 10,
            ])
            ->assertOk()
            ->assertJsonPath('data.widget.title', '総売上')
            ->assertJsonPath('data.widget.limit', 10);

        $this->actingAs($owner)
            ->deleteJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets/{$widget['widget_uuid']}")
            ->assertNoContent();

        $this->actingAs($owner)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets")
            ->assertOk()
            ->assertJsonCount(0, 'data.widgets');
    }

    /**
     * 何をtestしているか: widget の入力検証（type / source table アクセス / column 所属）を確認する。
     * どの仕様をtestしているか: widget は妥当な type と、dashboard owner がアクセス可能な source table と、その table に属する column のみ参照できる regression を検知する。
     */
    public function test_widget_validation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $dashboard = $this->createDashboard($owner);
        $table = $this->createTable($owner);
        $foreignTable = $this->createTable($other);

        $this->actingAs($owner)
            ->postJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets", [
                'source_table_uuid' => $table['table_uuid'],
                'type' => 'unknown',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type');

        $this->actingAs($owner)
            ->postJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets", [
                'source_table_uuid' => $foreignTable['table_uuid'],
                'type' => 'table',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('source_table_uuid');

        $foreignColumn = $this->createColumn($other, $foreignTable['table_uuid'], ['name' => 'X', 'type' => 'text']);

        $this->actingAs($owner)
            ->postJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets", [
                'source_table_uuid' => $table['table_uuid'],
                'type' => 'table',
                'group_by_column_uuid' => $foreignColumn['column_uuid'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('group_by_column_uuid');
    }

    /**
     * 何をtestしているか: editor は widget を管理でき、viewer は閲覧のみ可能なことを確認する。
     * どの仕様をtestしているか: widget 管理は owner/editor、閲覧は全 member という権限境界の regression を検知する。
     */
    public function test_editor_can_manage_and_viewer_is_read_only(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $viewer = User::factory()->create();
        $dashboard = $this->createDashboard($owner);
        $table = $this->createTable($owner);
        $this->shareMember($owner, $dashboard['dashboard_uuid'], $editor, 'editor');
        $this->shareMember($owner, $dashboard['dashboard_uuid'], $viewer, 'viewer');
        // editor が source table を扱えるよう table も共有する。
        $this->shareTableMember($owner, $table['table_uuid'], $editor, 'editor');

        $this->actingAs($editor)
            ->postJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets", [
                'source_table_uuid' => $table['table_uuid'],
                'type' => 'list',
            ])
            ->assertCreated();

        $this->actingAs($viewer)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets")
            ->assertOk()
            ->assertJsonCount(1, 'data.widgets');

        $this->actingAs($viewer)
            ->postJson("/api/dashboards/{$dashboard['dashboard_uuid']}/widgets", [
                'source_table_uuid' => $table['table_uuid'],
                'type' => 'list',
            ])
            ->assertNotFound();
    }

    /**
     * @return array{dashboard_uuid:string}
     */
    private function createDashboard(User $user): array
    {
        /** @var array{dashboard_uuid:string} $dashboard */
        $dashboard = $this->actingAs($user)
            ->postJson('/api/dashboards', ['name' => 'Widget Dashboard'])
            ->assertCreated()
            ->json('data.dashboard');

        return $dashboard;
    }

    /**
     * @return array{table_uuid:string}
     */
    private function createTable(User $user): array
    {
        /** @var array{table_uuid:string} $table */
        $table = $this->actingAs($user)
            ->postJson('/api/custom-tables', ['name' => 'Source Table'])
            ->assertCreated()
            ->json('data.custom_table');

        return $table;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{column_uuid:string}
     */
    private function createColumn(User $user, string $tableUuid, array $payload): array
    {
        /** @var array{column_uuid:string} $column */
        $column = $this->actingAs($user)
            ->postJson("/api/custom-tables/{$tableUuid}/columns", $payload)
            ->assertCreated()
            ->json('data.custom_column');

        return $column;
    }

    private function shareMember(User $owner, string $dashboardUuid, User $member, string $role): void
    {
        $this->actingAs($owner)
            ->postJson("/api/dashboards/{$dashboardUuid}/members", ['user_uuid' => $member->user_uuid, 'role' => $role])
            ->assertOk();
    }

    private function shareTableMember(User $owner, string $tableUuid, User $member, string $role): void
    {
        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$tableUuid}/members", ['user_uuid' => $member->user_uuid, 'role' => $role])
            ->assertOk();
    }
}
