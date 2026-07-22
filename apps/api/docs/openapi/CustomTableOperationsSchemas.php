<?php

namespace Docs\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CustomTableOperationPagination',
    required: ['page', 'per_page', 'total'],
    properties: [
        new OA\Property(property: 'page', type: 'integer', minimum: 1, example: 1),
        new OA\Property(property: 'per_page', type: 'integer', maximum: 100, minimum: 1, example: 20),
        new OA\Property(property: 'total', type: 'integer', minimum: 0, example: 1),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'CustomTableOperationActor',
    required: ['user_uuid', 'name', 'email'],
    properties: [
        new OA\Property(property: 'user_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'name', type: 'string', nullable: true),
        new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true),
    ],
    type: 'object',
    nullable: true,
)]
#[OA\Schema(
    schema: 'TableRevision',
    required: ['revision_uuid', 'revision_number', 'checkpoint_date', 'operation', 'summary', 'actor', 'created_at'],
    properties: [
        new OA\Property(property: 'revision_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        new OA\Property(property: 'revision_number', type: 'integer', minimum: 1, example: 12),
        new OA\Property(property: 'checkpoint_date', type: 'string', format: 'date', example: '2026-07-07'),
        new OA\Property(property: 'operation', type: 'string', enum: ['cell_update', 'row_update', 'column_update', 'draft_merge', 'integration_run', 'restore', 'backup_restore'], example: 'integration_run'),
        new OA\Property(property: 'summary', type: 'string', example: 'API integration appended 128 rows.'),
        new OA\Property(property: 'actor', ref: '#/components/schemas/CustomTableOperationActor'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-07-07T10:12:00+09:00'),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'TableRevisionDiff',
    required: ['from_revision_uuid', 'to_revision_uuid', 'summary', 'changes'],
    properties: [
        new OA\Property(property: 'from_revision_uuid', type: 'string', format: 'uuid'),
        new OA\Property(property: 'to_revision_uuid', type: 'string', format: 'uuid'),
        new OA\Property(
            property: 'summary',
            required: ['cell_changes', 'row_order_changes', 'column_order_changes', 'allowed_type_changes'],
            properties: [
                new OA\Property(property: 'cell_changes', type: 'integer', minimum: 0, example: 8),
                new OA\Property(property: 'row_order_changes', type: 'integer', minimum: 0, example: 1),
                new OA\Property(property: 'column_order_changes', type: 'integer', minimum: 0, example: 0),
                new OA\Property(property: 'allowed_type_changes', type: 'integer', minimum: 0, example: 1),
            ],
            type: 'object',
        ),
        new OA\Property(
            property: 'changes',
            type: 'array',
            items: new OA\Items(type: 'object', additionalProperties: new OA\AdditionalProperties),
        ),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'RevisionRestoreRequest',
    required: ['expected_revision_uuid'],
    properties: [
        new OA\Property(property: 'expected_revision_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'TableDraft',
    required: ['draft_uuid', 'table_uuid', 'name', 'description', 'status', 'base_main_revision_uuid', 'base_main_revision_number', 'change_summary', 'created_by', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'draft_uuid', type: 'string', format: 'uuid'),
        new OA\Property(property: 'table_uuid', type: 'string', format: 'uuid'),
        new OA\Property(property: 'name', type: 'string', nullable: true, example: 'July cleanup'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'status', type: 'string', enum: ['active'], example: 'active'),
        new OA\Property(property: 'base_main_revision_uuid', type: 'string', format: 'uuid'),
        new OA\Property(property: 'base_main_revision_number', type: 'integer', minimum: 1, example: 12),
        new OA\Property(
            property: 'change_summary',
            required: ['cell_changes', 'row_order_changes', 'column_order_changes', 'allowed_type_extensions', 'unresolved_conflicts'],
            properties: [
                new OA\Property(property: 'cell_changes', type: 'integer', minimum: 0, example: 4),
                new OA\Property(property: 'row_order_changes', type: 'integer', minimum: 0, example: 0),
                new OA\Property(property: 'column_order_changes', type: 'integer', minimum: 0, example: 1),
                new OA\Property(property: 'allowed_type_extensions', type: 'integer', minimum: 0, example: 1),
                new OA\Property(property: 'unresolved_conflicts', type: 'integer', minimum: 0, example: 0),
            ],
            type: 'object',
        ),
        new OA\Property(property: 'created_by', ref: '#/components/schemas/CustomTableOperationActor'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'TableDraftInput',
    required: ['name'],
    properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, minLength: 1, example: 'July cleanup'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'DraftCellInput',
    required: ['value'],
    properties: [
        new OA\Property(property: 'value', oneOf: [
            new OA\Schema(type: 'string', nullable: true),
            new OA\Schema(type: 'number', nullable: true),
            new OA\Schema(type: 'boolean', nullable: true),
        ], example: '123'),
        new OA\Property(property: 'value_type', type: 'string', enum: ['text', 'number', 'boolean', 'date', 'select'], nullable: true, example: 'number'),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'MergeConflict',
    required: ['conflict_uuid', 'entity_type', 'entity_uuid', 'field', 'base_value', 'main_value', 'draft_value', 'resolution'],
    properties: [
        new OA\Property(property: 'conflict_uuid', type: 'string', format: 'uuid'),
        new OA\Property(property: 'entity_type', type: 'string', enum: ['cell', 'row_order', 'column_order'], example: 'cell'),
        new OA\Property(property: 'entity_uuid', type: 'string'),
        new OA\Property(property: 'field', type: 'string', example: 'value'),
        new OA\Property(property: 'base_value', type: 'object', nullable: true, additionalProperties: new OA\AdditionalProperties),
        new OA\Property(property: 'main_value', type: 'object', nullable: true, additionalProperties: new OA\AdditionalProperties),
        new OA\Property(property: 'draft_value', type: 'object', nullable: true, additionalProperties: new OA\AdditionalProperties),
        new OA\Property(property: 'resolution', type: 'string', enum: ['main', 'draft', 'custom'], nullable: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'ExternalIntegration',
    required: ['integration_uuid', 'table_uuid', 'kind', 'name', 'enabled', 'credential', 'schedule', 'write_policy', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'integration_uuid', type: 'string', format: 'uuid'),
        new OA\Property(property: 'table_uuid', type: 'string', format: 'uuid'),
        new OA\Property(property: 'kind', type: 'string', enum: ['api', 'browser_automation'], example: 'api'),
        new OA\Property(property: 'name', type: 'string', example: 'Products API'),
        new OA\Property(property: 'enabled', type: 'boolean', example: true),
        new OA\Property(property: 'credential', type: 'object', additionalProperties: new OA\AdditionalProperties),
        new OA\Property(property: 'schedule', type: 'object', additionalProperties: new OA\AdditionalProperties),
        new OA\Property(property: 'write_policy', type: 'object', additionalProperties: new OA\AdditionalProperties),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'IntegrationInput',
    required: ['kind', 'name', 'config', 'write_policy'],
    properties: [
        new OA\Property(property: 'kind', type: 'string', enum: ['api', 'browser_automation'], example: 'api'),
        new OA\Property(property: 'name', type: 'string', maxLength: 255, minLength: 1, example: 'Products API'),
        new OA\Property(property: 'enabled', type: 'boolean', example: true),
        new OA\Property(property: 'config', type: 'object', additionalProperties: new OA\AdditionalProperties),
        new OA\Property(property: 'schedule', type: 'object', nullable: true, additionalProperties: new OA\AdditionalProperties),
        new OA\Property(property: 'write_policy', type: 'object', additionalProperties: new OA\AdditionalProperties),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'IntegrationCredentialInput',
    required: ['type', 'secret'],
    properties: [
        new OA\Property(property: 'type', type: 'string', enum: ['api_key', 'bearer_token', 'basic_password'], example: 'api_key'),
        new OA\Property(property: 'secret', type: 'object', writeOnly: true, additionalProperties: new OA\AdditionalProperties),
    ],
    type: 'object',
    additionalProperties: false,
)]
#[OA\Schema(
    schema: 'IntegrationRun',
    required: ['run_uuid', 'status', 'trigger', 'started_at', 'finished_at', 'records_read', 'records_written', 'error_summary'],
    properties: [
        new OA\Property(property: 'run_uuid', type: 'string', format: 'uuid'),
        new OA\Property(property: 'status', type: 'string', enum: ['queued', 'running', 'succeeded', 'failed', 'skipped'], example: 'queued'),
        new OA\Property(property: 'trigger', type: 'string', enum: ['manual', 'scheduled', 'test', 'rerun'], example: 'manual'),
        new OA\Property(property: 'started_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'finished_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'records_read', type: 'integer', minimum: 0, example: 0),
        new OA\Property(property: 'records_written', type: 'integer', minimum: 0, example: 0),
        new OA\Property(property: 'error_summary', type: 'string', nullable: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'TableBackup',
    required: ['backup_uuid', 'table_uuid', 'status', 'format', 'size_bytes', 'source_revision_uuid', 'source_revision_number', 'created_by', 'created_at', 'expires_at'],
    properties: [
        new OA\Property(property: 'backup_uuid', type: 'string', format: 'uuid'),
        new OA\Property(property: 'table_uuid', type: 'string', format: 'uuid'),
        new OA\Property(property: 'status', type: 'string', enum: ['queued', 'ready', 'failed'], example: 'ready'),
        new OA\Property(property: 'format', type: 'string', enum: ['json'], example: 'json'),
        new OA\Property(property: 'size_bytes', type: 'integer', minimum: 0, example: 20480),
        new OA\Property(property: 'source_revision_uuid', type: 'string', format: 'uuid'),
        new OA\Property(property: 'source_revision_number', type: 'integer', minimum: 1, example: 12),
        new OA\Property(property: 'created_by', ref: '#/components/schemas/CustomTableOperationActor'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'expires_at', type: 'string', format: 'date-time', nullable: true),
    ],
    type: 'object',
)]
#[OA\Schema(
    schema: 'TableBackupInput',
    properties: [
        new OA\Property(property: 'format', type: 'string', enum: ['json'], example: 'json'),
        new OA\Property(property: 'include_integrations', type: 'boolean', example: false),
    ],
    type: 'object',
    additionalProperties: false,
)]
final class CustomTableOperationsSchemas {}
