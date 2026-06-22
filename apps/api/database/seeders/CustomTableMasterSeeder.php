<?php

namespace Database\Seeders;

use App\Models\CustomColumnConstraintType;
use App\Models\CustomColumnType;
use App\Models\CustomTableMemberRole;
use Illuminate\Database\Seeder;

class CustomTableMasterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['code' => 'owner', 'name' => 'Owner'],
            ['code' => 'editor', 'name' => 'Editor'],
            ['code' => 'viewer', 'name' => 'Viewer'],
        ] as $role) {
            CustomTableMemberRole::query()->updateOrCreate(
                ['code' => $role['code']],
                ['name' => $role['name'], 'description' => null],
            );
        }

        foreach ([
            ['code' => 'text', 'name' => 'Text'],
            ['code' => 'number', 'name' => 'Number'],
            ['code' => 'boolean', 'name' => 'Boolean'],
            ['code' => 'date', 'name' => 'Date'],
            ['code' => 'select', 'name' => 'Select'],
        ] as $type) {
            CustomColumnType::query()->updateOrCreate(
                ['code' => $type['code']],
                ['name' => $type['name'], 'description' => null],
            );
        }

        foreach ([
            ['code' => 'min', 'name' => 'Minimum'],
            ['code' => 'max', 'name' => 'Maximum'],
            ['code' => 'integer', 'name' => 'Integer'],
            ['code' => 'decimal', 'name' => 'Decimal'],
            ['code' => 'min_length', 'name' => 'Minimum Length'],
            ['code' => 'max_length', 'name' => 'Maximum Length'],
            ['code' => 'contains', 'name' => 'Contains'],
            ['code' => 'regex', 'name' => 'Regular Expression'],
            ['code' => 'before', 'name' => 'Before'],
            ['code' => 'after', 'name' => 'After'],
            ['code' => 'in_options', 'name' => 'In Options'],
        ] as $constraintType) {
            CustomColumnConstraintType::query()->updateOrCreate(
                ['code' => $constraintType['code']],
                ['name' => $constraintType['name'], 'description' => null],
            );
        }
    }
}
