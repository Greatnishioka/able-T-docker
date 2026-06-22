<?php

namespace Docs\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CustomTable',
    required: ['table_uuid', 'name', 'description', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'table_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'name', type: 'string', nullable: true),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', nullable: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'CustomTableOverview',
    required: ['table_uuid', 'name', 'description', 'role', 'owner', 'member_count', 'column_count', 'row_count', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'table_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'name', type: 'string', nullable: true),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'role', type: 'string', example: 'owner'),
        new OA\Property(
            property: 'owner',
            required: ['user_uuid', 'name', 'email'],
            properties: [
                new OA\Property(property: 'user_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
                new OA\Property(property: 'name', type: 'string', nullable: true),
                new OA\Property(property: 'email', type: 'string', nullable: true),
            ],
            type: 'object',
            nullable: true,
        ),
        new OA\Property(property: 'member_count', type: 'integer'),
        new OA\Property(property: 'column_count', type: 'integer'),
        new OA\Property(property: 'row_count', type: 'integer'),
        new OA\Property(property: 'created_at', type: 'string', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', nullable: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'CustomColumn',
    required: ['column_uuid', 'name', 'type', 'default_value', 'sort_order', 'is_required', 'options', 'constraints', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'column_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'name', type: 'string', nullable: true),
        new OA\Property(property: 'type', type: 'string', nullable: true),
        new OA\Property(property: 'default_value', type: 'string', nullable: true),
        new OA\Property(property: 'sort_order', type: 'integer', maximum: 2147483647, minimum: 0),
        new OA\Property(property: 'is_required', type: 'boolean'),
        new OA\Property(
            property: 'options',
            type: 'array',
            items: new OA\Items(
                required: ['option_uuid', 'label', 'value', 'sort_order'],
                properties: [
                    new OA\Property(property: 'option_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
                    new OA\Property(property: 'label', type: 'string'),
                    new OA\Property(property: 'value', type: 'string'),
                    new OA\Property(property: 'sort_order', type: 'integer', maximum: 2147483647, minimum: 0),
                ],
                type: 'object',
            ),
        ),
        new OA\Property(
            property: 'constraints',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/CustomColumnConstraint'),
        ),
        new OA\Property(property: 'created_at', type: 'string', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', nullable: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'CustomColumnConstraint',
    required: ['constraint_uuid', 'code', 'parameters'],
    properties: [
        new OA\Property(property: 'constraint_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'code', type: 'string', example: 'min'),
        new OA\Property(property: 'parameters', type: 'object', nullable: true, additionalProperties: new OA\AdditionalProperties),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'CustomColumnConstraintInput',
    required: ['code'],
    properties: [
        new OA\Property(property: 'code', type: 'string', enum: ['min', 'max', 'integer', 'decimal', 'min_length', 'max_length', 'contains', 'regex', 'before', 'after', 'in_options'], example: 'min'),
        new OA\Property(property: 'parameters', type: 'object', nullable: true, additionalProperties: new OA\AdditionalProperties),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'CustomRow',
    required: ['row_uuid', 'values', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'row_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(
            property: 'values',
            type: 'object',
            additionalProperties: new OA\AdditionalProperties(
                anyOf: [
                    new OA\Schema(type: 'string', nullable: true),
                    new OA\Schema(type: 'boolean', nullable: true),
                ],
            ),
        ),
        new OA\Property(property: 'created_at', type: 'string', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', nullable: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'CustomTableMember',
    required: ['user_uuid', 'role'],
    properties: [
        new OA\Property(property: 'user_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', example: '019a0367-43e2-73dd-bd68-9cb1d2efea70'),
        new OA\Property(property: 'role', type: 'string', enum: ['owner', 'editor', 'viewer'], example: 'viewer'),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'CustomTableMemberInput',
    required: ['user_uuid', 'role'],
    properties: [
        new OA\Property(property: 'user_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', example: '019a0367-43e2-73dd-bd68-9cb1d2efea70'),
        new OA\Property(property: 'role', type: 'string', enum: ['owner', 'editor', 'viewer'], example: 'viewer'),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'DashboardOwner',
    required: ['user_uuid', 'name', 'email'],
    properties: [
        new OA\Property(property: 'user_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', example: '019a0367-43e2-73dd-bd68-9cb1d2efea70'),
        new OA\Property(property: 'name', type: 'string', nullable: true),
        new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true),
    ],
    type: 'object',
    nullable: true,
)]
#[OA\Schema(
    schema: 'Dashboard',
    required: ['dashboard_uuid', 'name', 'description', 'visibility', 'role', 'owner', 'share_token', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'dashboard_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'name', type: 'string', nullable: true),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'visibility', type: 'string', enum: ['private', 'restricted', 'internal', 'unlisted', 'public'], example: 'private'),
        new OA\Property(property: 'role', type: 'string', enum: ['owner', 'editor', 'viewer'], example: 'owner'),
        new OA\Property(property: 'owner', ref: '#/components/schemas/DashboardOwner'),
        new OA\Property(property: 'share_token', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', nullable: true, description: 'Token for unlisted/public access via /api/public/dashboards/{share_token}.'),
        new OA\Property(property: 'created_at', type: 'string', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', nullable: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'DashboardOverview',
    required: ['dashboard_uuid', 'name', 'description', 'visibility', 'role', 'owner', 'member_count', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'dashboard_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'name', type: 'string', nullable: true),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'visibility', type: 'string', enum: ['private', 'restricted', 'internal', 'unlisted', 'public'], example: 'private'),
        new OA\Property(property: 'role', type: 'string', enum: ['owner', 'editor', 'viewer'], example: 'owner'),
        new OA\Property(property: 'owner', ref: '#/components/schemas/DashboardOwner'),
        new OA\Property(property: 'member_count', type: 'integer', minimum: 0, example: 1),
        new OA\Property(property: 'created_at', type: 'string', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', nullable: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'DashboardMember',
    required: ['user_uuid', 'role'],
    properties: [
        new OA\Property(property: 'user_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', example: '019a0367-43e2-73dd-bd68-9cb1d2efea70'),
        new OA\Property(property: 'role', type: 'string', enum: ['owner', 'editor', 'viewer'], example: 'viewer'),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'DashboardMemberInput',
    required: ['user_uuid', 'role'],
    properties: [
        new OA\Property(property: 'user_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', example: '019a0367-43e2-73dd-bd68-9cb1d2efea70'),
        new OA\Property(property: 'role', type: 'string', enum: ['owner', 'editor', 'viewer'], example: 'viewer'),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'DashboardInput',
    required: ['name'],
    properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, minLength: 1, pattern: '.*\S.*', example: '営業ダッシュボード'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'visibility', type: 'string', enum: ['private', 'restricted', 'internal', 'unlisted', 'public'], example: 'private'),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'DashboardUpdateInput',
    properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, minLength: 1, pattern: '.*\S.*'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'visibility', type: 'string', enum: ['private', 'restricted', 'internal', 'unlisted', 'public']),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'WidgetFilter',
    required: ['column_uuid', 'operator', 'value', 'value_to'],
    properties: [
        new OA\Property(property: 'column_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'operator', type: 'string', example: 'equals'),
        new OA\Property(property: 'value', type: 'string', nullable: true),
        new OA\Property(property: 'value_to', type: 'string', nullable: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'WidgetFilterInput',
    required: ['column_uuid', 'operator'],
    properties: [
        new OA\Property(property: 'column_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'operator', type: 'string', enum: ['equals', 'not_equals', 'contains', 'starts_with', 'gt', 'gte', 'lt', 'lte', 'between', 'before', 'after', 'is_empty', 'is_not_empty', 'is_true', 'is_false']),
        new OA\Property(property: 'value', type: 'string', nullable: true),
        new OA\Property(property: 'value_to', type: 'string', nullable: true),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'Widget',
    required: ['widget_uuid', 'source_table_uuid', 'type', 'title', 'metric', 'group_by_column_uuid', 'value_column_uuid', 'sort_column_uuid', 'sort_direction', 'limit', 'position', 'filters', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'widget_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'source_table_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'type', type: 'string', enum: ['kpi', 'table', 'list', 'bar', 'line', 'pie'], example: 'kpi'),
        new OA\Property(property: 'title', type: 'string', nullable: true),
        new OA\Property(property: 'metric', type: 'string', nullable: true),
        new OA\Property(property: 'group_by_column_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', nullable: true),
        new OA\Property(property: 'value_column_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', nullable: true),
        new OA\Property(property: 'sort_column_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', nullable: true),
        new OA\Property(property: 'sort_direction', type: 'string', nullable: true),
        new OA\Property(property: 'limit', type: 'integer', minimum: 1, nullable: true),
        new OA\Property(property: 'position', type: 'integer', minimum: 0, example: 0),
        new OA\Property(property: 'filters', type: 'array', items: new OA\Items(ref: '#/components/schemas/WidgetFilter')),
        new OA\Property(property: 'created_at', type: 'string', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', nullable: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'WidgetInput',
    required: ['source_table_uuid', 'type'],
    properties: [
        new OA\Property(property: 'source_table_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'type', type: 'string', enum: ['kpi', 'table', 'list', 'bar', 'line', 'pie']),
        new OA\Property(property: 'title', type: 'string', maxLength: 255, nullable: true),
        new OA\Property(property: 'metric', type: 'string', enum: ['count', 'sum', 'avg', 'min', 'max'], nullable: true),
        new OA\Property(property: 'group_by_column_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', nullable: true),
        new OA\Property(property: 'value_column_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', nullable: true),
        new OA\Property(property: 'sort_column_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', nullable: true),
        new OA\Property(property: 'sort_direction', type: 'string', enum: ['asc', 'desc'], nullable: true),
        new OA\Property(property: 'limit', type: 'integer', maximum: 2147483647, minimum: 1, nullable: true),
        new OA\Property(property: 'position', type: 'integer', maximum: 2147483647, minimum: 0, nullable: true),
        new OA\Property(property: 'filters', type: 'array', items: new OA\Items(ref: '#/components/schemas/WidgetFilterInput')),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'WidgetResult',
    required: ['widget_uuid', 'type', 'title', 'result'],
    properties: [
        new OA\Property(property: 'widget_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'type', type: 'string', enum: ['kpi', 'table', 'list', 'bar', 'line', 'pie']),
        new OA\Property(property: 'title', type: 'string', nullable: true),
        new OA\Property(
            property: 'result',
            required: ['value', 'columns', 'rows', 'groups'],
            description: 'All widget types share this shape. Unused fields are null (value) or empty arrays (columns/rows/groups).',
            properties: [
                new OA\Property(property: 'value', type: 'number', nullable: true),
                new OA\Property(property: 'columns', type: 'array', items: new OA\Items(
                    required: ['column_uuid', 'name', 'type'],
                    properties: [
                        new OA\Property(property: 'column_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
                        new OA\Property(property: 'name', type: 'string', nullable: true),
                        new OA\Property(property: 'type', type: 'string', nullable: true),
                    ],
                    type: 'object',
                )),
                new OA\Property(property: 'rows', type: 'array', items: new OA\Items(
                    required: ['row_uuid', 'values'],
                    properties: [
                        new OA\Property(property: 'row_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
                        new OA\Property(property: 'values', type: 'object'),
                    ],
                    type: 'object',
                )),
                new OA\Property(property: 'groups', type: 'array', items: new OA\Items(
                    required: ['label', 'value'],
                    properties: [
                        new OA\Property(property: 'label', type: 'string'),
                        new OA\Property(property: 'value', type: 'number', nullable: true),
                    ],
                    type: 'object',
                )),
            ],
            type: 'object',
        ),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'WidgetUpdateInput',
    properties: [
        new OA\Property(property: 'type', type: 'string', enum: ['kpi', 'table', 'list', 'bar', 'line', 'pie']),
        new OA\Property(property: 'title', type: 'string', maxLength: 255, nullable: true),
        new OA\Property(property: 'metric', type: 'string', enum: ['count', 'sum', 'avg', 'min', 'max'], nullable: true),
        new OA\Property(property: 'group_by_column_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', nullable: true),
        new OA\Property(property: 'value_column_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', nullable: true),
        new OA\Property(property: 'sort_column_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', nullable: true),
        new OA\Property(property: 'sort_direction', type: 'string', enum: ['asc', 'desc'], nullable: true),
        new OA\Property(property: 'limit', type: 'integer', maximum: 2147483647, minimum: 1, nullable: true),
        new OA\Property(property: 'position', type: 'integer', maximum: 2147483647, minimum: 0, nullable: true),
        new OA\Property(property: 'filters', type: 'array', items: new OA\Items(ref: '#/components/schemas/WidgetFilterInput')),
    ],
    type: 'object',
    additionalProperties: false,
)]
final class Schemas {}
