<?php

namespace Tests\Feature\CustomTables;

use App\Models\User;
use Database\Seeders\CustomTableMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CustomTableConstraintSpecificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Custom table master data を投入し、constraint type master を利用できる状態にする。
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomTableMasterSeeder::class);
    }

    /**
     * 何をテストしているか: number column の min / max / integer / decimal constraints が境界値を含めて row 保存時に適用されることを確認する。
     * どの仕様をテストしているか: number constraints は型 validation 後に評価され、min/max は境界値を許可し、integer は小数を拒否し、decimal は数値として保存できる regression を検知する。
     */
    public function test_number_constraints_are_enforced_with_boundaries(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $integerAmount = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Integer Amount',
            'type' => 'number',
            'constraints' => [
                ['code' => 'min', 'parameters' => ['value' => 10]],
                ['code' => 'max', 'parameters' => ['value' => 20]],
                ['code' => 'integer'],
            ],
        ]);
        $decimalAmount = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Decimal Amount',
            'type' => 'number',
            'constraints' => [
                ['code' => 'decimal'],
            ],
        ]);

        $this->createRow($user, $table['table_uuid'], [
            $integerAmount['column_uuid'] => 10,
            $decimalAmount['column_uuid'] => 10.5,
        ]);
        $this->createRow($user, $table['table_uuid'], [
            $integerAmount['column_uuid'] => 20,
            $decimalAmount['column_uuid'] => '10.125',
        ]);

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [$integerAmount['column_uuid'] => 9],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("values.{$integerAmount['column_uuid']}");

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [$integerAmount['column_uuid'] => 21],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("values.{$integerAmount['column_uuid']}");

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [$integerAmount['column_uuid'] => 10.5],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("values.{$integerAmount['column_uuid']}");
    }

    /**
     * 何をテストしているか: text column の min_length / max_length / contains / regex constraints が境界値を含めて row 保存時に適用されることを確認する。
     * どの仕様をテストしているか: text constraints は空文字以外の text cell に適用され、長さ境界・部分一致・正規表現の regression を検知する。
     */
    public function test_text_constraints_are_enforced_with_boundaries(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $memo = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Memo',
            'type' => 'text',
            'constraints' => [
                ['code' => 'min_length', 'parameters' => ['value' => 5]],
                ['code' => 'max_length', 'parameters' => ['value' => 8]],
                ['code' => 'contains', 'parameters' => ['text' => 'OK']],
                ['code' => 'regex', 'parameters' => ['pattern' => '/^OK-[a-z]+$/']],
            ],
        ]);

        $this->createRow($user, $table['table_uuid'], [$memo['column_uuid'] => 'OK-abc']);
        $this->createRow($user, $table['table_uuid'], [$memo['column_uuid'] => 'OK-abcd']);

        foreach (['OK-a', 'NG-abc', 'OK-abcdef', 'OK-123'] as $invalidValue) {
            $this->actingAs($user)
                ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                    'values' => [$memo['column_uuid'] => $invalidValue],
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors("values.{$memo['column_uuid']}");
        }
    }

    /**
     * 何をテストしているか: date column の after / before constraints が境界値を拒否し範囲内の日付だけを保存できることを確認する。
     * どの仕様をテストしているか: before / after は指定日を含まない比較として評価される regression を検知する。
     */
    public function test_date_constraints_are_exclusive_boundaries(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $due = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Due',
            'type' => 'date',
            'constraints' => [
                ['code' => 'after', 'parameters' => ['value' => '2026-01-01']],
                ['code' => 'before', 'parameters' => ['value' => '2026-12-31']],
            ],
        ]);

        $this->createRow($user, $table['table_uuid'], [$due['column_uuid'] => '2026-01-02']);
        $this->createRow($user, $table['table_uuid'], [$due['column_uuid'] => '2026-12-30']);

        foreach (['2026-01-01', '2026-12-31'] as $invalidValue) {
            $this->actingAs($user)
                ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                    'values' => [$due['column_uuid'] => $invalidValue],
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors("values.{$due['column_uuid']}");
        }
    }

    /**
     * 何をテストしているか: 空 cell は constraint validation 対象外として保存されないことを確認する。
     * どの仕様をテストしているか: 空セルは value record を作成しないため、constraints は存在する cell value にだけ適用される regression を検知する。
     */
    public function test_empty_cells_do_not_violate_constraints(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $memo = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Memo',
            'type' => 'text',
            'constraints' => [
                ['code' => 'min_length', 'parameters' => ['value' => 5]],
            ],
        ]);
        $amount = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Amount',
            'type' => 'number',
            'constraints' => [
                ['code' => 'min', 'parameters' => ['value' => 10]],
            ],
        ]);

        $row = $this->createRow($user, $table['table_uuid'], [
            $memo['column_uuid'] => '',
            $amount['column_uuid'] => null,
        ]);

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}")
            ->assertOk()
            ->assertJsonMissingPath("data.custom_row.values.{$memo['column_uuid']}")
            ->assertJsonMissingPath("data.custom_row.values.{$amount['column_uuid']}");
    }

    /**
     * 何をテストしているか: column 更新時に constraints を置換・削除でき、既存 constraints と互換性がない type 変更は拒否されることを確認する。
     * どの仕様をテストしているか: constraints は partial update で未指定なら維持、指定時は全置換され、type と constraint の整合性を更新時にも検証する regression を検知する。
     */
    public function test_column_update_replaces_clears_and_revalidates_constraints(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $amount = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Amount',
            'type' => 'number',
            'constraints' => [
                ['code' => 'min', 'parameters' => ['value' => 10]],
            ],
        ]);

        $this->actingAs($user)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/columns/{$amount['column_uuid']}", [
                'name' => 'Amount Text',
                'type' => 'text',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('constraints.0.code');

        $updated = $this->actingAs($user)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/columns/{$amount['column_uuid']}", [
                'constraints' => [
                    ['code' => 'max', 'parameters' => ['value' => 100]],
                ],
            ])
            ->assertOk()
            ->assertJsonCount(1, 'data.custom_column.constraints')
            ->assertJsonPath('data.custom_column.constraints.0.code', 'max')
            ->json('data.custom_column');

        $this->assertDatabaseCount('custom_column_constraints', 1);
        $this->assertSame('max', $updated['constraints'][0]['code']);

        $this->actingAs($user)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/columns/{$amount['column_uuid']}", [
                'constraints' => [],
            ])
            ->assertOk()
            ->assertJsonCount(0, 'data.custom_column.constraints');

        $this->assertDatabaseCount('custom_column_constraints', 0);
    }

    /**
     * 何をテストしているか: constraint 定義の parameters validation が各 constraint type の仕様どおりに 422 を返すことを確認する。
     * どの仕様をテストしているか: min/max は numeric value、length は非負 integer、contains は非空 text、regex は有効 pattern、date 比較は valid date を要求する regression を検知する。
     */
    public function test_invalid_constraint_parameters_are_rejected_by_constraint_type(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);

        foreach ($this->invalidConstraintPayloads() as $payload) {
            $this->actingAs($user)
                ->postJson("/api/custom-tables/{$table['table_uuid']}/columns", $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('constraints.0.parameters');
        }
    }

    /**
     * constraint parameters の異常系 payload を返す。
     *
     * @return list<array{name:string,type:string,constraints:list<array{code:string,parameters:array<string, mixed>}>}>
     */
    private function invalidConstraintPayloads(): array
    {
        return [
            ['name' => 'Amount', 'type' => 'number', 'constraints' => [['code' => 'min', 'parameters' => ['value' => 'not numeric']]]],
            ['name' => 'Memo', 'type' => 'text', 'constraints' => [['code' => 'min_length', 'parameters' => ['value' => -1]]]],
            ['name' => 'Memo', 'type' => 'text', 'constraints' => [['code' => 'contains', 'parameters' => ['text' => '']]]],
            ['name' => 'Memo', 'type' => 'text', 'constraints' => [['code' => 'regex', 'parameters' => ['pattern' => '[invalid']]]],
            ['name' => 'Due', 'type' => 'date', 'constraints' => [['code' => 'before', 'parameters' => ['value' => '2026-02-31']]]],
        ];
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
            ->postJson('/api/custom-tables', ['name' => 'Constraint Spec Table'])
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
}
