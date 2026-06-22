<?php

namespace Tests\Feature\Dashboards;

use App\Models\User;
use Database\Seeders\DashboardMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Dashboard master data（visibility / role）を投入する。
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DashboardMasterSeeder::class);
    }

    /**
     * 何をtestしているか: owner が dashboard を作成・一覧・詳細・更新・削除できることを確認する。
     * どの仕様をtestしているか: dashboard の基本 CRUD を公開識別子 dashboard_uuid で行い、id を漏らさない regression を検知する。
     */
    public function test_owner_can_create_list_show_update_and_delete_dashboard(): void
    {
        $owner = User::factory()->create();

        $created = $this->actingAs($owner)
            ->postJson('/api/dashboards', ['name' => '営業ダッシュボード', 'description' => '今期の数値'])
            ->assertCreated()
            ->assertJsonPath('data.dashboard.name', '営業ダッシュボード')
            ->assertJsonPath('data.dashboard.visibility', 'private')
            ->assertJsonPath('data.dashboard.role', 'owner')
            ->assertJsonMissingPath('data.dashboard.id')
            ->json('data.dashboard');

        $this->assertIsString($created['dashboard_uuid']);

        $this->actingAs($owner)
            ->getJson('/api/dashboards')
            ->assertOk()
            ->assertJsonPath('data.dashboards.0.dashboard_uuid', $created['dashboard_uuid'])
            ->assertJsonPath('data.dashboards.0.role', 'owner')
            ->assertJsonPath('data.dashboards.0.owner.user_uuid', $owner->user_uuid)
            ->assertJsonPath('data.dashboards.0.member_count', 1)
            ->assertJsonMissingPath('data.dashboards.0.id');

        $this->actingAs($owner)
            ->getJson("/api/dashboards/{$created['dashboard_uuid']}")
            ->assertOk()
            ->assertJsonPath('data.dashboard.name', '営業ダッシュボード')
            ->assertJsonMissingPath('data.dashboard.id');

        $this->actingAs($owner)
            ->patchJson("/api/dashboards/{$created['dashboard_uuid']}", ['name' => '改名', 'visibility' => 'internal'])
            ->assertOk()
            ->assertJsonPath('data.dashboard.name', '改名')
            ->assertJsonPath('data.dashboard.visibility', 'internal');

        $this->actingAs($owner)
            ->deleteJson("/api/dashboards/{$created['dashboard_uuid']}")
            ->assertNoContent();

        $this->actingAs($owner)
            ->getJson("/api/dashboards/{$created['dashboard_uuid']}")
            ->assertNotFound();
    }

    /**
     * 何をtestしているか: owner が dashboard を共有し、member の一覧・権限変更・解除ができることを確認する。
     * どの仕様をtestしているか: dashboard 共有 API が user_uuid を公開識別子として member を owner/editor/viewer で管理する regression を検知する。
     */
    public function test_owner_can_share_dashboard_and_manage_members(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $dashboard = $this->createDashboard($owner);

        $this->actingAs($owner)
            ->postJson("/api/dashboards/{$dashboard['dashboard_uuid']}/members", [
                'user_uuid' => $viewer->user_uuid,
                'role' => 'viewer',
            ])
            ->assertOk()
            ->assertJsonPath('data.dashboard_member.user_uuid', $viewer->user_uuid)
            ->assertJsonPath('data.dashboard_member.role', 'viewer')
            ->assertJsonMissingPath('data.dashboard_member.user_id');

        $this->actingAs($owner)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/members")
            ->assertOk()
            ->assertJsonCount(2, 'data.dashboard_members');

        $this->actingAs($owner)
            ->patchJson("/api/dashboards/{$dashboard['dashboard_uuid']}/members", [
                'user_uuid' => $viewer->user_uuid,
                'role' => 'editor',
            ])
            ->assertOk()
            ->assertJsonPath('data.dashboard_member.role', 'editor');

        $this->actingAs($owner)
            ->deleteJson("/api/dashboards/{$dashboard['dashboard_uuid']}/members/{$viewer->user_uuid}")
            ->assertNoContent();

        $this->actingAs($owner)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/members")
            ->assertOk()
            ->assertJsonCount(1, 'data.dashboard_members');
    }

    /**
     * 何をtestしているか: viewer は閲覧でき、member 管理や削除はできないことを確認する。
     * どの仕様をtestしているか: dashboard の owner/editor/viewer 権限境界の regression を検知する。
     */
    public function test_member_role_permissions_are_enforced(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $outsider = User::factory()->create();
        $dashboard = $this->createDashboard($owner);
        $this->shareMember($owner, $dashboard['dashboard_uuid'], $viewer, 'viewer');

        $this->actingAs($viewer)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}")
            ->assertOk()
            ->assertJsonPath('data.dashboard.role', 'viewer');

        $this->actingAs($viewer)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}/members")
            ->assertNotFound();

        $this->actingAs($viewer)
            ->deleteJson("/api/dashboards/{$dashboard['dashboard_uuid']}")
            ->assertNotFound();

        $this->actingAs($outsider)
            ->getJson("/api/dashboards/{$dashboard['dashboard_uuid']}")
            ->assertNotFound();
    }

    /**
     * 何をtestしているか: 未認証アクセスと validation error が正しく返ることを確認する。
     * どの仕様をtestしているか: 認証必須と、name / visibility / user_uuid の入力検証の regression を検知する。
     */
    public function test_validation_and_authentication(): void
    {
        $this->getJson('/api/dashboards')->assertUnauthorized();

        $owner = User::factory()->create();

        $this->actingAs($owner)
            ->postJson('/api/dashboards', ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->actingAs($owner)
            ->postJson('/api/dashboards', ['name' => 'x', 'visibility' => 'unknown'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('visibility');

        $dashboard = $this->createDashboard($owner);

        $this->actingAs($owner)
            ->postJson("/api/dashboards/{$dashboard['dashboard_uuid']}/members", [
                'user_uuid' => '01920000-0000-7000-8000-000000000000',
                'role' => 'viewer',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_uuid');
    }

    /**
     * @return array{dashboard_uuid:string}
     */
    private function createDashboard(User $user): array
    {
        /** @var array{dashboard_uuid:string} $dashboard */
        $dashboard = $this->actingAs($user)
            ->postJson('/api/dashboards', ['name' => 'Spec Dashboard'])
            ->assertCreated()
            ->json('data.dashboard');

        return $dashboard;
    }

    private function shareMember(User $owner, string $dashboardUuid, User $member, string $role): void
    {
        $this->actingAs($owner)
            ->postJson("/api/dashboards/{$dashboardUuid}/members", [
                'user_uuid' => $member->user_uuid,
                'role' => $role,
            ])
            ->assertOk();
    }
}
