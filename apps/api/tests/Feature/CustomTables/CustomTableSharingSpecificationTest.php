<?php

namespace Tests\Feature\CustomTables;

use App\Models\CustomTableMember;
use App\Models\CustomTableMemberRole;
use App\Models\User;
use Database\Seeders\CustomTableMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CustomTableSharingSpecificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Custom table master data を投入し、role master を利用できる状態にする。
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomTableMasterSeeder::class);
    }

    /**
     * 何をテストしているか: owner / editor / viewer の table / column / row 操作権限 matrix を確認する。
     * どの仕様をテストしているか: owner は管理可能、editor は編集可能だが table/member 管理不可、viewer は読み取りと search のみ可能という共有権限の regression を検知する。
     */
    public function test_member_role_permission_matrix_is_enforced(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $viewer = User::factory()->create();
        $table = $this->createTable($owner);
        $memo = $this->createColumn($owner, $table['table_uuid'], ['name' => 'Memo', 'type' => 'text']);
        $row = $this->createRow($owner, $table['table_uuid'], [$memo['column_uuid'] => 'visible']);
        $this->shareMember($owner, $table['table_uuid'], $editor, 'editor');
        $this->shareMember($owner, $table['table_uuid'], $viewer, 'viewer');

        $this->actingAs($editor)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/columns/{$memo['column_uuid']}", ['name' => 'Edited Memo'])
            ->assertOk()
            ->assertJsonPath('data.custom_column.name', 'Edited Memo');

        $this->actingAs($editor)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", ['values' => [$memo['column_uuid'] => 'editor row']])
            ->assertCreated();

        $this->actingAs($editor)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}", ['name' => 'Editor Cannot Rename Table'])
            ->assertNotFound();

        $this->actingAs($editor)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/members")
            ->assertNotFound();

        $this->actingAs($viewer)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}")
            ->assertOk()
            ->assertJsonPath("data.custom_row.values.{$memo['column_uuid']}", 'visible');

        $this->actingAs($viewer)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows/search", [
                'filters' => [
                    ['column_uuid' => $memo['column_uuid'], 'operator' => 'contains', 'value' => 'vis'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1);

        $this->actingAs($viewer)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/columns", ['name' => 'Blocked', 'type' => 'text'])
            ->assertNotFound();

        $this->actingAs($viewer)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}", ['values' => [$memo['column_uuid'] => 'blocked']])
            ->assertNotFound();
    }

    /**
     * 何をテストしているか: owner 移譲後に owner が 1 人だけ残り、旧 owner は editor として編集権限のみ保持することを確認する。
     * どの仕様をテストしているか: owner 移譲は共有解除ではなく role 変更として扱い、owner 1 人制約と旧 owner の管理権限剥奪の regression を検知する。
     */
    public function test_owner_transfer_keeps_exactly_one_owner_and_downgrades_previous_owner_to_editor(): void
    {
        $owner = User::factory()->create();
        $nextOwner = User::factory()->create();
        $table = $this->createTable($owner);
        $memo = $this->createColumn($owner, $table['table_uuid'], ['name' => 'Memo', 'type' => 'text']);

        $this->actingAs($owner)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/members", [
                'user_uuid' => $nextOwner->user_uuid,
                'role' => 'owner',
            ])
            ->assertOk()
            ->assertJsonPath('data.custom_table_member.user_uuid', $nextOwner->user_uuid)
            ->assertJsonMissingPath('data.custom_table_member.user_id')
            ->assertJsonPath('data.custom_table_member.role', 'owner');

        $this->assertSame(1, $this->memberCountByRole($table['table_uuid'], 'owner'));
        $this->assertSame('editor', $this->memberRole($table['table_uuid'], $owner));
        $this->assertSame('owner', $this->memberRole($table['table_uuid'], $nextOwner));

        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", ['values' => [$memo['column_uuid'] => 'old owner can edit']])
            ->assertCreated();

        $this->actingAs($owner)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/members")
            ->assertNotFound();

        $this->actingAs($nextOwner)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/members")
            ->assertOk()
            ->assertJsonCount(2, 'data.custom_table_members');
    }

    /**
     * 何をテストしているか: owner 削除・owner 降格・存在しない member 削除が 422 になることを確認する。
     * どの仕様をテストしているか: owner が 0 件になる更新/削除は禁止し、member 管理 API は存在しない member を validation error として扱う regression を検知する。
     */
    public function test_member_management_rejects_invalid_owner_and_missing_member_operations(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $missingMember = User::factory()->create();
        $table = $this->createTable($owner);
        $this->shareMember($owner, $table['table_uuid'], $viewer, 'viewer');

        $this->actingAs($owner)
            ->deleteJson("/api/custom-tables/{$table['table_uuid']}/members/{$owner->user_uuid}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->actingAs($owner)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/members", [
                'user_uuid' => $owner->user_uuid,
                'role' => 'viewer',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->actingAs($owner)
            ->deleteJson("/api/custom-tables/{$table['table_uuid']}/members/{$missingMember->user_uuid}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_uuid');
    }

    /**
     * 何をテストしているか: 共有解除後の user が table / rows / search にアクセスできなくなることを確認する。
     * どの仕様をテストしているか: custom_table_members の削除は読み取り権限も含めて即時に失効させる regression を検知する。
     */
    public function test_removed_member_loses_read_and_search_access(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $table = $this->createTable($owner);
        $memo = $this->createColumn($owner, $table['table_uuid'], ['name' => 'Memo', 'type' => 'text']);
        $row = $this->createRow($owner, $table['table_uuid'], [$memo['column_uuid'] => 'visible']);
        $this->shareMember($owner, $table['table_uuid'], $viewer, 'viewer');

        $this->actingAs($owner)
            ->deleteJson("/api/custom-tables/{$table['table_uuid']}/members/{$viewer->user_uuid}")
            ->assertNoContent();

        $this->actingAs($viewer)
            ->getJson("/api/custom-tables/{$table['table_uuid']}")
            ->assertNotFound();

        $this->actingAs($viewer)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}")
            ->assertNotFound();

        $this->actingAs($viewer)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows/search", [
                'filters' => [
                    ['column_uuid' => $memo['column_uuid'], 'operator' => 'contains', 'value' => 'vis'],
                ],
            ])
            ->assertNotFound();
    }

    /**
     * 何をテストしているか: member API の request validation が user_uuid / role の境界値を拒否することを確認する。
     * どの仕様をテストしているか: 共有対象 user は既存 user、role は owner/editor/viewer の master role のみ許可する regression を検知する。
     */
    public function test_member_request_validation_rejects_unknown_user_and_role(): void
    {
        $owner = User::factory()->create();
        $table = $this->createTable($owner);

        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/members", [
                'user_uuid' => '01920000-0000-7000-8000-000000000000',
                'role' => 'viewer',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_uuid');

        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/members", [
                'user_uuid' => $owner->user_uuid,
                'role' => 'admin',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    /**
     * Feature test 内で table を作成する。
     *
     * @return array{table_uuid:string,name:string|null,description:string|null,created_at:string|null,updated_at:string|null}
     */
    private function createTable(User $user): array
    {
        /** @var array{table_uuid:string,name:string|null,description:string|null,created_at:string|null,updated_at:string|null} $table */
        $table = $this->actingAs($user)
            ->postJson('/api/custom-tables', ['name' => 'Sharing Spec Table'])
            ->assertCreated()
            ->json('data.custom_table');

        return $table;
    }

    /**
     * Feature test 内で column を作成する。
     *
     * @param  array<string, mixed>  $payload
     * @return array{column_uuid:string,name:string,type:string,default_value:string|null,sort_order:int,is_required:bool,options:list<array{option_uuid:string,label:string,value:string,sort_order:int}>,constraints:list<array{constraint_uuid:string,code:string,parameters:array<string,mixed>|null}>,created_at:string|null,updated_at:string|null}
     */
    private function createColumn(User $user, string $tableUuid, array $payload): array
    {
        /** @var array{column_uuid:string,name:string,type:string,default_value:string|null,sort_order:int,is_required:bool,options:list<array{option_uuid:string,label:string,value:string,sort_order:int}>,constraints:list<array{constraint_uuid:string,code:string,parameters:array<string,mixed>|null}>,created_at:string|null,updated_at:string|null} $column */
        $column = $this->actingAs($user)
            ->postJson("/api/custom-tables/{$tableUuid}/columns", $payload)
            ->assertCreated()
            ->json('data.custom_column');

        return $column;
    }

    /**
     * Feature test 内で row を作成する。
     *
     * @param  array<string, string|int|float|bool|null>  $values
     * @return array{row_uuid:string,values:array<string,string|bool|null>,created_at:string|null,updated_at:string|null}
     */
    private function createRow(User $user, string $tableUuid, array $values): array
    {
        /** @var array{row_uuid:string,values:array<string,string|bool|null>,created_at:string|null,updated_at:string|null} $row */
        $row = $this->actingAs($user)
            ->postJson("/api/custom-tables/{$tableUuid}/rows", ['values' => $values])
            ->assertCreated()
            ->json('data.custom_row');

        return $row;
    }

    /**
     * Feature test 内で table member を追加・更新する。
     */
    private function shareMember(User $owner, string $tableUuid, User $member, string $role): void
    {
        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$tableUuid}/members", [
                'user_uuid' => $member->user_uuid,
                'role' => $role,
            ])
            ->assertOk();
    }

    /**
     * table uuid と user から member role code を取得する。
     */
    private function memberRole(string $tableUuid, User $user): ?string
    {
        $member = CustomTableMember::query()
            ->whereHas('table', static fn ($query) => $query->where('table_uuid', $tableUuid))
            ->where('user_id', $user->id)
            ->with('role')
            ->first();

        return $member?->role?->code;
    }

    /**
     * table uuid と role code から member 件数を取得する。
     */
    private function memberCountByRole(string $tableUuid, string $role): int
    {
        $roleId = CustomTableMemberRole::query()->where('code', $role)->value('id');

        return CustomTableMember::query()
            ->whereHas('table', static fn ($query) => $query->where('table_uuid', $tableUuid))
            ->where('role_id', $roleId)
            ->count();
    }
}
