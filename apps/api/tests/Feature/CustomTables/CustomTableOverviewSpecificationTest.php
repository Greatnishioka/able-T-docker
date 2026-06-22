<?php

namespace Tests\Feature\CustomTables;

use App\Models\User;
use Database\Seeders\CustomTableMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CustomTableOverviewSpecificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Custom table master data を投入する。
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomTableMasterSeeder::class);
    }

    /**
     * 何をテストしているか: GET /api/custom-tables の各テーブルが role / owner / member_count / column_count / row_count を含むことを確認する。
     * どの仕様をテストしているか: スプレッドシート一覧画面向けに、一覧 API が自分の権限・オーナー・共有人数・サイズを公開する regression を検知する。
     */
    public function test_table_overview_exposes_role_owner_and_counts_for_owner(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $table = $this->createTable($owner);
        $memo = $this->createColumn($owner, $table['table_uuid']);
        $this->createRow($owner, $table['table_uuid'], [$memo['column_uuid'] => 'visible']);
        $this->shareMember($owner, $table['table_uuid'], $viewer, 'viewer');

        $this->actingAs($owner)
            ->getJson('/api/custom-tables')
            ->assertOk()
            ->assertJsonPath('data.custom_tables.0.table_uuid', $table['table_uuid'])
            ->assertJsonPath('data.custom_tables.0.role', 'owner')
            ->assertJsonPath('data.custom_tables.0.owner.user_uuid', $owner->user_uuid)
            ->assertJsonPath('data.custom_tables.0.owner.email', $owner->email)
            ->assertJsonPath('data.custom_tables.0.member_count', 2)
            ->assertJsonPath('data.custom_tables.0.column_count', 1)
            ->assertJsonPath('data.custom_tables.0.row_count', 1)
            ->assertJsonMissingPath('data.custom_tables.0.owner.id');
    }

    /**
     * 何をテストしているか: 共有された viewer の一覧では role=viewer かつ owner 情報が owner 本人を指すことを確認する。
     * どの仕様をテストしているか: 共有されたテーブルでも「誰のシートか」と「自分の権限」を正しく公開する regression を検知する。
     */
    public function test_table_overview_shows_viewer_role_and_owner_for_shared_member(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $table = $this->createTable($owner);
        $this->shareMember($owner, $table['table_uuid'], $viewer, 'viewer');

        $this->actingAs($viewer)
            ->getJson('/api/custom-tables')
            ->assertOk()
            ->assertJsonPath('data.custom_tables.0.role', 'viewer')
            ->assertJsonPath('data.custom_tables.0.owner.user_uuid', $owner->user_uuid)
            ->assertJsonPath('data.custom_tables.0.member_count', 2);
    }

    /**
     * @return array{table_uuid:string}
     */
    private function createTable(User $user): array
    {
        /** @var array{table_uuid:string} $table */
        $table = $this->actingAs($user)
            ->postJson('/api/custom-tables', ['name' => 'Overview Table'])
            ->assertCreated()
            ->json('data.custom_table');

        return $table;
    }

    /**
     * @return array{column_uuid:string}
     */
    private function createColumn(User $user, string $tableUuid): array
    {
        /** @var array{column_uuid:string} $column */
        $column = $this->actingAs($user)
            ->postJson("/api/custom-tables/{$tableUuid}/columns", ['name' => 'Memo', 'type' => 'text'])
            ->assertCreated()
            ->json('data.custom_column');

        return $column;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function createRow(User $user, string $tableUuid, array $values): void
    {
        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$tableUuid}/rows", ['values' => $values])
            ->assertCreated();
    }

    private function shareMember(User $owner, string $tableUuid, User $member, string $role): void
    {
        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$tableUuid}/members", [
                'user_uuid' => $member->user_uuid,
                'role' => $role,
            ])
            ->assertOk();
    }
}
