<?php

namespace Tests\Feature\Contract;

use App\Models\User;
use Database\Seeders\CustomTableMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Spectator\Spectator;
use Tests\TestCase;

final class CustomTableContractTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Contract test のため master data と OpenAPI document を準備する。
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomTableMasterSeeder::class);
        Artisan::call('l5-swagger:generate');
        Spectator::using('api-docs.json');
    }

    /**
     * 何をテストしているか: GET /api/custom-column-types の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom column types 一覧 endpoint の payload shape (code/name/description) を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_index_custom_column_types_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/custom-column-types')
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: GET /api/custom-tables の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom tables 一覧 endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_index_custom_tables_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $this->createTable($user);

        $this->actingAs($user)
            ->getJson('/api/custom-tables')
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: POST /api/custom-tables の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom table 作成 endpoint の 201 payload を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_store_custom_table_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/custom-tables', ['name' => 'Contract Table', 'description' => 'desc'])
            ->assertCreated()
            ->assertValidResponse(201);
    }

    /**
     * 何をテストしているか: GET /api/custom-tables/{tableUuid} の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom table 詳細 endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_show_custom_table_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$table['table_uuid']}")
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: PATCH /api/custom-tables/{tableUuid} の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom table 更新 endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_update_custom_table_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);

        $this->actingAs($user)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}", ['name' => 'Renamed'])
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: DELETE /api/custom-tables/{tableUuid} の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom table 削除 endpoint の 204 を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_destroy_custom_table_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);

        $this->actingAs($user)
            ->deleteJson("/api/custom-tables/{$table['table_uuid']}")
            ->assertNoContent()
            ->assertValidResponse(204);
    }

    /**
     * 何をテストしているか: GET /api/custom-tables/{tableUuid}/columns の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom columns 一覧 endpoint の payload shape (options を含む) を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_index_custom_columns_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $this->createColumn($user, $table['table_uuid']);

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/columns")
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: POST /api/custom-tables/{tableUuid}/columns の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom column 作成 endpoint の 201 payload を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_store_custom_column_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/columns", [
                'name' => 'Title',
                'type' => 'text',
                'sort_order' => 0,
                'is_required' => false,
            ])
            ->assertCreated()
            ->assertValidResponse(201);
    }

    /**
     * 何をテストしているか: GET /api/custom-tables/{tableUuid}/columns/{columnUuid} の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom column 詳細 endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_show_custom_column_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $column = $this->createColumn($user, $table['table_uuid']);

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/columns/{$column['column_uuid']}")
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: PATCH /api/custom-tables/{tableUuid}/columns/{columnUuid} の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom column 更新 endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_update_custom_column_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $column = $this->createColumn($user, $table['table_uuid']);

        $this->actingAs($user)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/columns/{$column['column_uuid']}", [
                'name' => 'Renamed Column',
            ])
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: DELETE /api/custom-tables/{tableUuid}/columns/{columnUuid} の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom column 削除 endpoint の 204 を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_destroy_custom_column_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $column = $this->createColumn($user, $table['table_uuid']);

        $this->actingAs($user)
            ->deleteJson("/api/custom-tables/{$table['table_uuid']}/columns/{$column['column_uuid']}")
            ->assertNoContent()
            ->assertValidResponse(204);
    }

    /**
     * 何をテストしているか: GET /api/custom-tables/{tableUuid}/rows の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom rows 一覧 endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_index_custom_rows_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $column = $this->createColumn($user, $table['table_uuid']);
        $this->createRow($user, $table['table_uuid'], [$column['column_uuid'] => 'value']);

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/rows")
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: POST /api/custom-tables/{tableUuid}/rows の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom row 作成 endpoint の 201 payload を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_store_custom_row_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $column = $this->createColumn($user, $table['table_uuid']);

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [$column['column_uuid'] => 'value'],
            ])
            ->assertCreated()
            ->assertValidResponse(201);
    }

    /**
     * 何をテストしているか: GET /api/custom-tables/{tableUuid}/rows/{rowUuid} の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom row 詳細 endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_show_custom_row_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $column = $this->createColumn($user, $table['table_uuid']);
        $row = $this->createRow($user, $table['table_uuid'], [$column['column_uuid'] => 'value']);

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}")
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: PATCH /api/custom-tables/{tableUuid}/rows/{rowUuid} の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom row 更新 endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_update_custom_row_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $column = $this->createColumn($user, $table['table_uuid']);
        $row = $this->createRow($user, $table['table_uuid'], [$column['column_uuid'] => 'value']);

        $this->actingAs($user)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}", [
                'values' => [$column['column_uuid'] => 'updated'],
            ])
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: DELETE /api/custom-tables/{tableUuid}/rows/{rowUuid} の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom row 削除 endpoint の 204 を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_destroy_custom_row_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $column = $this->createColumn($user, $table['table_uuid']);
        $row = $this->createRow($user, $table['table_uuid'], [$column['column_uuid'] => 'value']);

        $this->actingAs($user)
            ->deleteJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}")
            ->assertNoContent()
            ->assertValidResponse(204);
    }

    /**
     * 何をテストしているか: PATCH /api/custom-tables/{tableUuid}/rows/{rowUuid}/cells/{columnUuid} の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom cell 更新 endpoint の 204 を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_update_custom_cell_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $column = $this->createColumn($user, $table['table_uuid']);
        $row = $this->createRow($user, $table['table_uuid'], [$column['column_uuid'] => 'value']);

        $this->actingAs($user)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}/cells/{$column['column_uuid']}", [
                'value' => 'updated',
            ])
            ->assertNoContent()
            ->assertValidResponse(204);
    }

    /**
     * 何をテストしているか: POST /api/custom-tables/{tableUuid}/rows/search の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom row search endpoint の payload shape (pagination 含む) を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_custom_row_search_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows/search", [
                'page' => 1,
                'per_page' => 50,
            ])
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: GET /api/custom-tables/{tableUuid}/members の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom table members 一覧 endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_index_custom_table_members_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/members")
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: POST /api/custom-tables/{tableUuid}/members の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom table member 追加 endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_store_custom_table_member_response_matches_openapi_contract(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $table = $this->createTable($owner);

        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/members", [
                'user_uuid' => $member->user_uuid,
                'role' => 'viewer',
            ])
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: PATCH /api/custom-tables/{tableUuid}/members の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom table member 更新 endpoint の payload shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_update_custom_table_member_response_matches_openapi_contract(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $table = $this->createTable($owner);
        $this->shareMember($owner, $table['table_uuid'], $member, 'viewer');

        $this->actingAs($owner)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/members", [
                'user_uuid' => $member->user_uuid,
                'role' => 'editor',
            ])
            ->assertOk()
            ->assertValidResponse(200);
    }

    /**
     * 何をテストしているか: DELETE /api/custom-tables/{tableUuid}/members/{userUuid} の response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: Custom table member 削除 endpoint の 204 を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_destroy_custom_table_member_response_matches_openapi_contract(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $table = $this->createTable($owner);
        $this->shareMember($owner, $table['table_uuid'], $member, 'viewer');

        $this->actingAs($owner)
            ->deleteJson("/api/custom-tables/{$table['table_uuid']}/members/{$member->user_uuid}")
            ->assertNoContent()
            ->assertValidResponse(204);
    }

    /**
     * 何をテストしているか: POST /api/custom-tables の validation error (422) response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: validation error の error response shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_store_custom_table_validation_error_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/custom-tables', ['name' => str_repeat('a', 1000)])
            ->assertUnprocessable()
            ->assertValidResponse(422);
    }

    /**
     * 何をテストしているか: GET /api/custom-tables/{tableUuid} の not found (404) response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: 存在しない resource の error response shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_show_custom_table_not_found_response_matches_openapi_contract(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/custom-tables/01920000-0000-7000-8000-000000000000')
            ->assertNotFound()
            ->assertValidResponse(404);
    }

    /**
     * 何をテストしているか: 未認証時の GET /api/custom-tables (401) response が OpenAPI contract と一致することを確認する。
     * どの仕様をテストしているか: 未認証 error response shape を OpenAPI 仕様で公開している regression を検知する。
     */
    public function test_unauthenticated_request_response_matches_openapi_contract(): void
    {
        $this->getJson('/api/custom-tables')
            ->assertUnauthorized()
            ->assertValidResponse(401);
    }

    /**
     * Contract test 内で table を作成するための helper。
     *
     * @return array{table_uuid:string,name:string|null,description:string|null,created_at:string|null,updated_at:string|null}
     */
    private function createTable(User $user): array
    {
        /** @var array{table_uuid:string,name:string|null,description:string|null,created_at:string|null,updated_at:string|null} $table */
        $table = $this->actingAs($user)
            ->postJson('/api/custom-tables', ['name' => 'Contract Table'])
            ->assertCreated()
            ->json('data.custom_table');

        return $table;
    }

    /**
     * Contract test 内で column を作成するための helper。
     *
     * @return array{column_uuid:string,name:string,type:string,default_value:string|null,sort_order:int,is_required:bool,options:list<array{option_uuid:string,label:string,value:string,sort_order:int}>,constraints:list<array{constraint_uuid:string,code:string,parameters:array<string,mixed>|null}>,created_at:string|null,updated_at:string|null}
     */
    private function createColumn(User $user, string $tableUuid): array
    {
        /** @var array{column_uuid:string,name:string,type:string,default_value:string|null,sort_order:int,is_required:bool,options:list<array{option_uuid:string,label:string,value:string,sort_order:int}>,constraints:list<array{constraint_uuid:string,code:string,parameters:array<string,mixed>|null}>,created_at:string|null,updated_at:string|null} $column */
        $column = $this->actingAs($user)
            ->postJson("/api/custom-tables/{$tableUuid}/columns", [
                'name' => 'Title',
                'type' => 'text',
                'sort_order' => 0,
                'is_required' => false,
            ])
            ->assertCreated()
            ->json('data.custom_column');

        return $column;
    }

    /**
     * Contract test 内で row を作成するための helper。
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
     * Contract test 内で table member を追加するための helper。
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
}
