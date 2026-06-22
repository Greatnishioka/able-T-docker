<?php

namespace Database\Seeders;

use App\Models\DashboardMemberRole;
use App\Models\DashboardVisibility;
use App\Models\FilterOperator;
use App\Models\SortDirection;
use App\Models\WidgetMetric;
use App\Models\WidgetType;
use Illuminate\Database\Seeder;

class DashboardMasterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['code' => 'private', 'name' => 'Private'],
            ['code' => 'restricted', 'name' => 'Restricted'],
            ['code' => 'internal', 'name' => 'Internal'],
            ['code' => 'unlisted', 'name' => 'Unlisted'],
            ['code' => 'public', 'name' => 'Public'],
        ] as $visibility) {
            DashboardVisibility::query()->updateOrCreate(
                ['code' => $visibility['code']],
                ['name' => $visibility['name'], 'description' => null],
            );
        }

        foreach ([
            ['code' => 'owner', 'name' => 'Owner'],
            ['code' => 'editor', 'name' => 'Editor'],
            ['code' => 'viewer', 'name' => 'Viewer'],
        ] as $role) {
            DashboardMemberRole::query()->updateOrCreate(
                ['code' => $role['code']],
                ['name' => $role['name'], 'description' => null],
            );
        }

        foreach ([
            ['code' => 'kpi', 'name' => 'KPI'],
            ['code' => 'table', 'name' => 'Table'],
            ['code' => 'list', 'name' => 'List'],
            ['code' => 'bar', 'name' => 'Bar Chart'],
            ['code' => 'line', 'name' => 'Line Chart'],
            ['code' => 'pie', 'name' => 'Pie Chart'],
        ] as $type) {
            WidgetType::query()->updateOrCreate(
                ['code' => $type['code']],
                ['name' => $type['name'], 'description' => null],
            );
        }

        foreach ([
            ['code' => 'count', 'name' => 'Count'],
            ['code' => 'sum', 'name' => 'Sum'],
            ['code' => 'avg', 'name' => 'Average'],
            ['code' => 'min', 'name' => 'Minimum'],
            ['code' => 'max', 'name' => 'Maximum'],
        ] as $metric) {
            WidgetMetric::query()->updateOrCreate(
                ['code' => $metric['code']],
                ['name' => $metric['name'], 'description' => null],
            );
        }

        foreach ([
            ['code' => 'asc', 'name' => 'Ascending'],
            ['code' => 'desc', 'name' => 'Descending'],
        ] as $direction) {
            SortDirection::query()->updateOrCreate(
                ['code' => $direction['code']],
                ['name' => $direction['name'], 'description' => null],
            );
        }

        foreach ([
            ['code' => 'equals', 'name' => 'Equals'],
            ['code' => 'not_equals', 'name' => 'Not Equals'],
            ['code' => 'contains', 'name' => 'Contains'],
            ['code' => 'starts_with', 'name' => 'Starts With'],
            ['code' => 'gt', 'name' => 'Greater Than'],
            ['code' => 'gte', 'name' => 'Greater Than Or Equal'],
            ['code' => 'lt', 'name' => 'Less Than'],
            ['code' => 'lte', 'name' => 'Less Than Or Equal'],
            ['code' => 'between', 'name' => 'Between'],
            ['code' => 'before', 'name' => 'Before'],
            ['code' => 'after', 'name' => 'After'],
            ['code' => 'is_empty', 'name' => 'Is Empty'],
            ['code' => 'is_not_empty', 'name' => 'Is Not Empty'],
            ['code' => 'is_true', 'name' => 'Is True'],
            ['code' => 'is_false', 'name' => 'Is False'],
        ] as $operator) {
            FilterOperator::query()->updateOrCreate(
                ['code' => $operator['code']],
                ['name' => $operator['name'], 'description' => null],
            );
        }
    }
}
