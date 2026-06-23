<?php

namespace Tests\Feature\CustomTables;

use App\Models\CustomColumn;
use App\Models\User;
use Database\Seeders\CustomTableMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CustomTableApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomTableMasterSeeder::class);
    }

    public function test_guest_cannot_create_custom_table(): void
    {
        $this->postJson('/api/custom-tables', [
            'name' => 'Sales Pipeline',
        ])->assertUnauthorized();
    }

    public function test_owner_can_create_list_update_show_and_delete_custom_table(): void
    {
        $user = User::factory()->create();

        $created = $this->actingAs($user)
            ->postJson('/api/custom-tables', [
                'name' => 'Sales Pipeline',
                'description' => 'Deals by account',
            ])
            ->assertCreated()
            ->assertJsonPath('data.custom_table.name', 'Sales Pipeline')
            ->json('data.custom_table');

        $this->assertDatabaseHas('custom_table_details', ['name' => 'Sales Pipeline']);
        $this->assertDatabaseHas('custom_table_members', ['user_id' => $user->id]);

        $this->actingAs($user)
            ->getJson('/api/custom-tables')
            ->assertOk()
            ->assertJsonPath('data.custom_tables.0.table_uuid', $created['table_uuid']);

        $this->actingAs($user)
            ->patchJson("/api/custom-tables/{$created['table_uuid']}", [
                'name' => 'Updated Pipeline',
                'description' => null,
            ])
            ->assertOk()
            ->assertJsonPath('data.custom_table.name', 'Updated Pipeline')
            ->assertJsonPath('data.custom_table.description', null);

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$created['table_uuid']}")
            ->assertOk()
            ->assertJsonPath('data.custom_table.name', 'Updated Pipeline');

        $this->actingAs($user)
            ->deleteJson("/api/custom-tables/{$created['table_uuid']}")
            ->assertNoContent();

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$created['table_uuid']}")
            ->assertNotFound();
    }

    public function test_other_user_cannot_access_custom_table(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $table = $this->actingAs($owner)
            ->postJson('/api/custom-tables', ['name' => 'Owner Table'])
            ->json('data.custom_table');

        $this->actingAs($other)
            ->getJson("/api/custom-tables/{$table['table_uuid']}")
            ->assertNotFound();

        $this->actingAs($other)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}", ['name' => 'Stolen'])
            ->assertNotFound();
    }

    public function test_column_crud_and_column_types(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);

        $this->actingAs($user)
            ->getJson('/api/custom-column-types')
            ->assertOk()
            ->assertJsonPath('data.custom_column_types.0.code', 'text');

        $column = $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/columns", [
                'name' => 'Status',
                'type' => 'select',
                'sort_order' => 1,
                'options' => [
                    ['label' => 'Open', 'value' => 'open'],
                    ['label' => 'Closed', 'value' => 'closed'],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.custom_column.name', 'Status')
            ->assertJsonPath('data.custom_column.type', 'select')
            ->assertJsonCount(2, 'data.custom_column.options')
            ->json('data.custom_column');

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/columns/{$column['column_uuid']}")
            ->assertOk()
            ->assertJsonPath('data.custom_column.options.0.value', 'open');

        $this->actingAs($user)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/columns/{$column['column_uuid']}", [
                'name' => 'Stage',
                'options' => [
                    ['label' => 'Won', 'value' => 'won'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.custom_column.name', 'Stage')
            ->assertJsonCount(1, 'data.custom_column.options');

        $this->actingAs($user)
            ->deleteJson("/api/custom-tables/{$table['table_uuid']}/columns/{$column['column_uuid']}")
            ->assertNoContent();

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/columns/{$column['column_uuid']}")
            ->assertNotFound();
    }

    public function test_unknown_column_type_is_rejected(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/columns", [
                'name' => 'Broken',
                'type' => 'json',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type');
    }

    public function test_row_values_are_stored_by_type_and_empty_cells_are_skipped(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);

        $text = $this->createColumn($user, $table['table_uuid'], ['name' => 'Memo', 'type' => 'text']);
        $emptyText = $this->createColumn($user, $table['table_uuid'], ['name' => 'Empty Memo', 'type' => 'text']);
        $number = $this->createColumn($user, $table['table_uuid'], ['name' => 'Amount', 'type' => 'number']);
        $boolean = $this->createColumn($user, $table['table_uuid'], ['name' => 'Active', 'type' => 'boolean']);
        $date = $this->createColumn($user, $table['table_uuid'], ['name' => 'Due', 'type' => 'date']);
        $select = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Status',
            'type' => 'select',
            'options' => [
                ['label' => 'Open', 'value' => 'open'],
            ],
        ]);

        $row = $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [
                    $text['column_uuid'] => 'Follow up',
                    $emptyText['column_uuid'] => '',
                    $number['column_uuid'] => 0,
                    $boolean['column_uuid'] => false,
                    $date['column_uuid'] => '2026-05-23',
                    $select['column_uuid'] => $select['options'][0]['option_uuid'],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath("data.custom_row.values.{$text['column_uuid']}", 'Follow up')
            ->assertJsonPath("data.custom_row.values.{$boolean['column_uuid']}", false)
            ->json('data.custom_row');

        $this->assertDatabaseHas('custom_text_values', ['value' => 'Follow up']);
        $this->assertDatabaseMissing('custom_text_values', ['value' => '']);
        $this->assertDatabaseHas('custom_number_values', ['value' => '0.000000']);
        $this->assertDatabaseHas('custom_boolean_values', ['value' => false]);
        $this->assertDatabaseHas('custom_date_values', ['value' => '2026-05-23']);
        $this->assertDatabaseCount('custom_select_values', 1);

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}")
            ->assertOk()
            ->assertJsonPath("data.custom_row.values.{$select['column_uuid']}", $select['options'][0]['option_uuid']);
    }

    public function test_type_mismatches_and_invalid_select_options_are_rejected(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $number = $this->createColumn($user, $table['table_uuid'], ['name' => 'Amount', 'type' => 'number']);
        $boolean = $this->createColumn($user, $table['table_uuid'], ['name' => 'Active', 'type' => 'boolean']);
        $firstSelect = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Status',
            'type' => 'select',
            'options' => [
                ['label' => 'Open', 'value' => 'open'],
            ],
        ]);
        $secondSelect = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Priority',
            'type' => 'select',
            'options' => [
                ['label' => 'High', 'value' => 'high'],
            ],
        ]);

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [$number['column_uuid'] => 'abc'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("values.{$number['column_uuid']}");

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [$boolean['column_uuid'] => 'false'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("values.{$boolean['column_uuid']}");

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [$firstSelect['column_uuid'] => $secondSelect['options'][0]['option_uuid']],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("values.{$firstSelect['column_uuid']}");
    }

    public function test_owner_can_update_single_cell_without_replacing_other_cells(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $memo = $this->createColumn($user, $table['table_uuid'], ['name' => 'Memo', 'type' => 'text']);
        $amount = $this->createColumn($user, $table['table_uuid'], ['name' => 'Amount', 'type' => 'number']);

        $row = $this->createRow($user, $table['table_uuid'], [
            $memo['column_uuid'] => 'before',
            $amount['column_uuid'] => 10,
        ]);

        $this->actingAs($user)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}/cells/{$memo['column_uuid']}", [
                'value' => 'after',
            ])
            ->assertNoContent();

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}")
            ->assertOk()
            ->assertJsonPath("data.custom_row.values.{$memo['column_uuid']}", 'after')
            ->assertJsonPath("data.custom_row.values.{$amount['column_uuid']}", '10.000000');

        $this->actingAs($user)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}/cells/{$memo['column_uuid']}", [
                'value' => null,
            ])
            ->assertNoContent();

        $this->actingAs($user)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}")
            ->assertOk()
            ->assertJsonMissingPath("data.custom_row.values.{$memo['column_uuid']}")
            ->assertJsonPath("data.custom_row.values.{$amount['column_uuid']}", '10.000000');
    }

    public function test_single_cell_update_rejects_invalid_value_and_unauthorized_access(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $table = $this->createTable($owner);
        $amount = $this->createColumn($owner, $table['table_uuid'], ['name' => 'Amount', 'type' => 'number']);
        $row = $this->createRow($owner, $table['table_uuid'], [$amount['column_uuid'] => 10]);

        $this->actingAs($owner)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}/cells/{$amount['column_uuid']}", [
                'value' => 'not numeric',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('value');

        $this->actingAs($owner)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}/cells/{$amount['column_uuid']}", [
                'value' => ['nested' => true],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('value');

        $this->actingAs($other)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}/cells/{$amount['column_uuid']}", [
                'value' => 20,
            ])
            ->assertNotFound();
    }

    public function test_row_and_column_delete_remove_related_values(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $text = $this->createColumn($user, $table['table_uuid'], ['name' => 'Memo', 'type' => 'text']);

        $row = $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [$text['column_uuid'] => 'Delete me'],
            ])
            ->json('data.custom_row');

        $this->assertDatabaseHas('custom_text_values', ['value' => 'Delete me']);

        $this->actingAs($user)
            ->deleteJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}")
            ->assertNoContent();

        $this->assertDatabaseMissing('custom_text_values', ['value' => 'Delete me']);

        $row = $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [$text['column_uuid'] => 'Delete by column'],
            ])
            ->json('data.custom_row');

        $this->actingAs($user)
            ->deleteJson("/api/custom-tables/{$table['table_uuid']}/columns/{$text['column_uuid']}")
            ->assertNoContent();

        $this->assertDatabaseMissing('custom_text_values', ['value' => 'Delete by column']);
        $this->assertDatabaseHas('custom_rows', ['row_uuid' => $row['row_uuid']]);
    }

    /**
     * row search が型別 filter と複数条件の AND 条件で対象行だけを返す仕様をテストする。
     * text / number / boolean / date / select の代表 operator と pagination metadata の回帰を検知する。
     */
    public function test_owner_can_search_rows_with_typed_filters_and_and_conditions(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $memo = $this->createColumn($user, $table['table_uuid'], ['name' => 'Memo', 'type' => 'text']);
        $amount = $this->createColumn($user, $table['table_uuid'], ['name' => 'Amount', 'type' => 'number']);
        $active = $this->createColumn($user, $table['table_uuid'], ['name' => 'Active', 'type' => 'boolean']);
        $due = $this->createColumn($user, $table['table_uuid'], ['name' => 'Due', 'type' => 'date']);
        $status = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Status',
            'type' => 'select',
            'options' => [
                ['label' => 'Open', 'value' => 'open'],
                ['label' => 'Closed', 'value' => 'closed'],
            ],
        ]);

        $matching = $this->createRow($user, $table['table_uuid'], [
            $memo['column_uuid'] => 'Follow up with foo',
            $amount['column_uuid'] => 75,
            $active['column_uuid'] => true,
            $due['column_uuid'] => '2026-05-25',
            $status['column_uuid'] => $status['options'][0]['option_uuid'],
        ]);
        $this->createRow($user, $table['table_uuid'], [
            $memo['column_uuid'] => 'Follow up with foo',
            $amount['column_uuid'] => 150,
            $active['column_uuid'] => true,
            $due['column_uuid'] => '2026-05-25',
            $status['column_uuid'] => $status['options'][0]['option_uuid'],
        ]);
        $this->createRow($user, $table['table_uuid'], [
            $memo['column_uuid'] => 'Different memo',
            $amount['column_uuid'] => 75,
            $active['column_uuid'] => false,
            $due['column_uuid'] => '2026-06-01',
            $status['column_uuid'] => $status['options'][1]['option_uuid'],
        ]);

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows/search", [
                'filters' => [
                    ['column_uuid' => $memo['column_uuid'], 'operator' => 'contains', 'value' => 'foo'],
                    ['column_uuid' => $amount['column_uuid'], 'operator' => 'between', 'value' => ['from' => 10, 'to' => 100]],
                    ['column_uuid' => $active['column_uuid'], 'operator' => 'is_true'],
                    ['column_uuid' => $due['column_uuid'], 'operator' => 'before', 'value' => '2026-06-01'],
                    ['column_uuid' => $status['column_uuid'], 'operator' => 'in', 'value' => [$status['options'][0]['option_uuid']]],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Custom rows searched.')
            ->assertJsonPath('data.custom_rows.0.row_uuid', $matching['row_uuid'])
            ->assertJsonCount(1, 'data.custom_rows')
            ->assertJsonPath('data.pagination.current_page', 1)
            ->assertJsonPath('data.pagination.total', 1);
    }

    /**
     * row search が filter 未指定、空セルの sort 位置、page / per_page を処理する仕様をテストする。
     * 空セルを value record の不存在として扱うことと pagination 境界値の回帰を検知する。
     */
    public function test_row_search_supports_empty_filters_sorting_and_paging(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);
        $amount = $this->createColumn($user, $table['table_uuid'], ['name' => 'Amount', 'type' => 'number']);

        $empty = $this->createRow($user, $table['table_uuid'], []);
        $low = $this->createRow($user, $table['table_uuid'], [$amount['column_uuid'] => 10]);
        $high = $this->createRow($user, $table['table_uuid'], [$amount['column_uuid'] => 20]);

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows/search", [
                'sort' => ['column_uuid' => $amount['column_uuid'], 'direction' => 'asc', 'empty' => 'first'],
                'page' => 1,
                'per_page' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('data.custom_rows.0.row_uuid', $empty['row_uuid'])
            ->assertJsonPath('data.custom_rows.1.row_uuid', $low['row_uuid'])
            ->assertJsonPath('data.pagination.total', 3)
            ->assertJsonPath('data.pagination.last_page', 2);

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows/search", [
                'filters' => [
                    ['column_uuid' => $amount['column_uuid'], 'operator' => 'is_not_empty'],
                ],
                'sort' => ['column_uuid' => $amount['column_uuid'], 'direction' => 'desc', 'empty' => 'last'],
                'page' => 1,
                'per_page' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('data.custom_rows.0.row_uuid', $high['row_uuid'])
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.pagination.last_page', 2);
    }

    /**
     * row search が未認証、権限外 table、不正 column、型不一致 operator、不正 value を拒否する仕様をテストする。
     * 存在しない resource の秘匿、between 境界、select option の所属検証、value 不要 operator の回帰を検知する。
     */
    public function test_row_search_rejects_unauthorized_and_invalid_conditions(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $table = $this->createTable($owner);
        $otherTable = $this->createTable($owner);
        $amount = $this->createColumn($owner, $table['table_uuid'], ['name' => 'Amount', 'type' => 'number']);
        $memo = $this->createColumn($owner, $table['table_uuid'], ['name' => 'Memo', 'type' => 'text']);
        $otherColumn = $this->createColumn($owner, $otherTable['table_uuid'], ['name' => 'Other', 'type' => 'text']);
        $status = $this->createColumn($owner, $table['table_uuid'], [
            'name' => 'Status',
            'type' => 'select',
            'options' => [
                ['label' => 'Open', 'value' => 'open'],
            ],
        ]);
        $priority = $this->createColumn($owner, $table['table_uuid'], [
            'name' => 'Priority',
            'type' => 'select',
            'options' => [
                ['label' => 'High', 'value' => 'high'],
            ],
        ]);

        $this->app['auth']->forgetGuards();

        $this->postJson("/api/custom-tables/{$table['table_uuid']}/rows/search")->assertUnauthorized();

        $this->actingAs($other)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows/search")
            ->assertNotFound();

        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows/search", [
                'filters' => [
                    ['column_uuid' => $otherColumn['column_uuid'], 'operator' => 'contains', 'value' => 'foo'],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('filters.0.column_uuid');

        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows/search", [
                'filters' => [
                    ['column_uuid' => $memo['column_uuid'], 'operator' => 'between', 'value' => ['from' => 'a', 'to' => 'z']],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('filters.0.operator');

        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows/search", [
                'filters' => [
                    ['column_uuid' => $amount['column_uuid'], 'operator' => 'between', 'value' => ['from' => 100, 'to' => 10]],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('filters.0.value');

        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows/search", [
                'filters' => [
                    ['column_uuid' => $status['column_uuid'], 'operator' => 'equals', 'value' => $priority['options'][0]['option_uuid']],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('filters.0.value');

        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows/search", [
                'filters' => [
                    ['column_uuid' => $amount['column_uuid'], 'operator' => 'is_empty', 'value' => 1],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('filters.0.value');
    }

    public function test_column_constraints_are_saved_and_enforced_for_rows_and_cells(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);

        $amount = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Amount',
            'type' => 'number',
            'constraints' => [
                ['code' => 'min', 'parameters' => ['value' => 10]],
                ['code' => 'integer'],
            ],
        ]);
        $memo = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Memo',
            'type' => 'text',
            'constraints' => [
                ['code' => 'min_length', 'parameters' => ['value' => 5]],
                ['code' => 'contains', 'parameters' => ['text' => 'OK']],
                ['code' => 'regex', 'parameters' => ['pattern' => '/^OK-.+/']],
            ],
        ]);
        $due = $this->createColumn($user, $table['table_uuid'], [
            'name' => 'Due',
            'type' => 'date',
            'constraints' => [
                ['code' => 'after', 'parameters' => ['value' => '2026-01-01']],
                ['code' => 'before', 'parameters' => ['value' => '2026-12-31']],
            ],
        ]);

        $this->assertDatabaseHas('custom_column_constraints', ['column_id' => $this->columnId($amount['column_uuid'])]);
        $this->assertSame('min', $amount['constraints'][0]['code']);

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [
                    $amount['column_uuid'] => 9,
                    $memo['column_uuid'] => 'OK-valid',
                    $due['column_uuid'] => '2026-06-01',
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("values.{$amount['column_uuid']}");

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [
                    $amount['column_uuid'] => 10.5,
                    $memo['column_uuid'] => 'OK-valid',
                    $due['column_uuid'] => '2026-06-01',
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("values.{$amount['column_uuid']}");

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [
                    $amount['column_uuid'] => 10,
                    $memo['column_uuid'] => 'NG',
                    $due['column_uuid'] => '2026-06-01',
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("values.{$memo['column_uuid']}");

        $row = $this->createRow($user, $table['table_uuid'], [
            $amount['column_uuid'] => 10,
            $memo['column_uuid'] => 'OK-valid',
            $due['column_uuid'] => '2026-06-01',
        ]);

        $this->actingAs($user)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}/cells/{$due['column_uuid']}", [
                'value' => '2027-01-01',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('value');
    }

    public function test_invalid_column_constraints_are_rejected(): void
    {
        $user = User::factory()->create();
        $table = $this->createTable($user);

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/columns", [
                'name' => 'Memo',
                'type' => 'text',
                'constraints' => [
                    ['code' => 'min', 'parameters' => ['value' => 1]],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('constraints.0.code');

        $this->actingAs($user)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/columns", [
                'name' => 'Memo',
                'type' => 'text',
                'constraints' => [
                    ['code' => 'regex', 'parameters' => ['pattern' => '[invalid']],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('constraints.0.parameters');
    }

    public function test_owner_can_share_with_editor_and_viewer_permissions_are_enforced(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $viewer = User::factory()->create();
        $table = $this->createTable($owner);
        $memo = $this->createColumn($owner, $table['table_uuid'], ['name' => 'Memo', 'type' => 'text']);
        $row = $this->createRow($owner, $table['table_uuid'], [$memo['column_uuid'] => 'readable']);

        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/members", [
                'user_uuid' => $editor->user_uuid,
                'role' => 'editor',
            ])
            ->assertOk()
            ->assertJsonPath('data.custom_table_member.role', 'editor');

        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/members", [
                'user_uuid' => $viewer->user_uuid,
                'role' => 'viewer',
            ])
            ->assertOk()
            ->assertJsonPath('data.custom_table_member.role', 'viewer');

        $this->actingAs($editor)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [$memo['column_uuid'] => 'edited'],
            ])
            ->assertCreated();

        $this->actingAs($editor)
            ->deleteJson("/api/custom-tables/{$table['table_uuid']}")
            ->assertNotFound();

        $this->actingAs($viewer)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/rows/{$row['row_uuid']}")
            ->assertOk()
            ->assertJsonPath("data.custom_row.values.{$memo['column_uuid']}", 'readable');

        $this->actingAs($viewer)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/rows", [
                'values' => [$memo['column_uuid'] => 'blocked'],
            ])
            ->assertNotFound();
    }

    public function test_owner_can_transfer_ownership_and_remove_shared_members(): void
    {
        $owner = User::factory()->create();
        $nextOwner = User::factory()->create();
        $viewer = User::factory()->create();
        $table = $this->createTable($owner);

        $this->actingAs($owner)
            ->postJson("/api/custom-tables/{$table['table_uuid']}/members", [
                'user_uuid' => $viewer->user_uuid,
                'role' => 'viewer',
            ])
            ->assertOk();

        $this->actingAs($owner)
            ->deleteJson("/api/custom-tables/{$table['table_uuid']}/members/{$owner->user_uuid}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->actingAs($owner)
            ->patchJson("/api/custom-tables/{$table['table_uuid']}/members", [
                'user_uuid' => $nextOwner->user_uuid,
                'role' => 'owner',
            ])
            ->assertOk()
            ->assertJsonPath('data.custom_table_member.role', 'owner');

        $this->actingAs($owner)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/members")
            ->assertNotFound();

        $this->actingAs($nextOwner)
            ->getJson("/api/custom-tables/{$table['table_uuid']}/members")
            ->assertOk()
            ->assertJsonPath('data.custom_table_members.0.user_uuid', $owner->user_uuid)
            ->assertJsonMissingPath('data.custom_table_members.0.user_id');

        $this->actingAs($nextOwner)
            ->deleteJson("/api/custom-tables/{$table['table_uuid']}/members/{$viewer->user_uuid}")
            ->assertNoContent();

        $this->actingAs($viewer)
            ->getJson("/api/custom-tables/{$table['table_uuid']}")
            ->assertNotFound();
    }

    /**
     * @return array<string, mixed>
     */
    private function createTable(User $user): array
    {
        return $this->actingAs($user)
            ->postJson('/api/custom-tables', ['name' => 'Example Table'])
            ->assertCreated()
            ->json('data.custom_table');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function createColumn(User $user, string $tableUuid, array $payload): array
    {
        return $this->actingAs($user)
            ->postJson("/api/custom-tables/$tableUuid/columns", $payload)
            ->assertCreated()
            ->json('data.custom_column');
    }

    /**
     * @param  array<string, string|int|float|bool|null>  $values
     * @return array<string, mixed>
     */
    private function createRow(User $user, string $tableUuid, array $values): array
    {
        return $this->actingAs($user)
            ->postJson("/api/custom-tables/$tableUuid/rows", ['values' => $values])
            ->assertCreated()
            ->json('data.custom_row');
    }

    private function columnId(string $columnUuid): int
    {
        return (int) CustomColumn::query()->where('column_uuid', $columnUuid)->value('id');
    }
}
