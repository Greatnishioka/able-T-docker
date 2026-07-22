<?php

namespace Docs\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Tag(name: 'TableRevisions', description: 'Table revision, diff, and restore APIs.')]
#[OA\Tag(name: 'TableDrafts', description: 'Table draft, conflict, and merge APIs.')]
#[OA\Tag(name: 'Integrations', description: 'External API and browser automation integration APIs.')]
#[OA\Tag(name: 'Backups', description: 'Table backup export and restore APIs.')]
#[OA\Get(
    path: '/api/custom-tables/{table_uuid}/revisions',
    operationId: 'indexTableRevisions',
    description: 'List active-day checkpoints and committed table operation summaries.',
    tags: ['TableRevisions'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
        new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
        new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', maximum: 100, minimum: 1, default: 20)),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Table revisions retrieved', content: new OA\JsonContent(required: ['status', 'message', 'data'], properties: [
            new OA\Property(property: 'status', type: 'integer', example: 200),
            new OA\Property(property: 'message', type: 'string', example: 'Table revisions retrieved.'),
            new OA\Property(property: 'data', required: ['revisions', 'pagination'], properties: [
                new OA\Property(property: 'revisions', type: 'array', items: new OA\Items(ref: '#/components/schemas/TableRevision')),
                new OA\Property(property: 'pagination', ref: '#/components/schemas/CustomTableOperationPagination'),
            ], type: 'object'),
        ], type: 'object')),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Get(
    path: '/api/custom-tables/{table_uuid}/revisions/{revision_uuid}',
    operationId: 'showTableRevision',
    description: 'Show one table revision checkpoint or committed operation summary.',
    tags: ['TableRevisions'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        new OA\Parameter(name: 'revision_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Table revision retrieved', content: new OA\JsonContent(required: ['status', 'message', 'data'], properties: [
            new OA\Property(property: 'status', type: 'integer', example: 200),
            new OA\Property(property: 'message', type: 'string', example: 'Table revision retrieved.'),
            new OA\Property(property: 'data', required: ['revision'], properties: [
                new OA\Property(property: 'revision', ref: '#/components/schemas/TableRevision'),
            ], type: 'object'),
        ], type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Get(
    path: '/api/custom-tables/{table_uuid}/revisions/{revision_uuid}/diff',
    operationId: 'showTableRevisionDiff',
    description: 'Compare a revision with the current main revision or another revision.',
    tags: ['TableRevisions'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        new OA\Parameter(name: 'revision_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        new OA\Parameter(name: 'to_revision_uuid', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'uuid', nullable: true)),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Table revision diff retrieved', content: new OA\JsonContent(required: ['status', 'message', 'data'], properties: [
            new OA\Property(property: 'status', type: 'integer', example: 200),
            new OA\Property(property: 'message', type: 'string', example: 'Table revision diff retrieved.'),
            new OA\Property(property: 'data', required: ['diff'], properties: [
                new OA\Property(property: 'diff', ref: '#/components/schemas/TableRevisionDiff'),
            ], type: 'object'),
        ], type: 'object')),
    ],
)]
#[OA\Post(
    path: '/api/custom-tables/{table_uuid}/revisions/{revision_uuid}/restore',
    operationId: 'restoreTableRevision',
    description: 'Restore a previous table revision and create a new main revision.',
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/RevisionRestoreRequest')),
    tags: ['TableRevisions'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        new OA\Parameter(name: 'revision_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Table revision restored', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 409, description: 'Revision conflict', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Get(path: '/api/custom-tables/{table_uuid}/drafts', operationId: 'indexTableDrafts', description: 'List active table drafts.', tags: ['TableDrafts'], parameters: [
    new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
], responses: [
    new OA\Response(response: 200, description: 'Table drafts retrieved', content: new OA\JsonContent(required: ['status', 'message', 'data'], properties: [
        new OA\Property(property: 'status', type: 'integer', example: 200),
        new OA\Property(property: 'message', type: 'string', example: 'Table drafts retrieved.'),
        new OA\Property(property: 'data', required: ['drafts'], properties: [
            new OA\Property(property: 'drafts', type: 'array', items: new OA\Items(ref: '#/components/schemas/TableDraft')),
        ], type: 'object'),
    ], type: 'object')),
])]
#[OA\Post(path: '/api/custom-tables/{table_uuid}/drafts', operationId: 'storeTableDraft', description: 'Create a draft from the current main revision.', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/TableDraftInput')), tags: ['TableDrafts'], parameters: [
    new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
], responses: [
    new OA\Response(response: 201, description: 'Table draft created', content: new OA\JsonContent(type: 'object')),
    new OA\Response(response: 409, description: 'Draft limit reached', content: new OA\JsonContent(type: 'object')),
])]
#[OA\Patch(path: '/api/custom-tables/{table_uuid}/drafts/{draft_uuid}/cells/{row_uuid}/{column_uuid}', operationId: 'updateTableDraftCell', description: 'Set one draft cell value in the overlay.', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/DraftCellInput')), tags: ['TableDrafts'], parameters: [
    new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
    new OA\Parameter(name: 'draft_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
    new OA\Parameter(name: 'row_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
    new OA\Parameter(name: 'column_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
], responses: [
    new OA\Response(response: 200, description: 'Draft cell updated', content: new OA\JsonContent(type: 'object')),
])]
#[OA\Get(path: '/api/custom-tables/{table_uuid}/drafts/{draft_uuid}/conflicts', operationId: 'indexTableDraftConflicts', description: 'Recompute and list merge conflicts for a draft.', tags: ['TableDrafts'], parameters: [
    new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
    new OA\Parameter(name: 'draft_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
], responses: [
    new OA\Response(response: 200, description: 'Draft conflicts retrieved', content: new OA\JsonContent(required: ['status', 'message', 'data'], properties: [
        new OA\Property(property: 'status', type: 'integer', example: 200),
        new OA\Property(property: 'message', type: 'string', example: 'Table draft conflicts retrieved.'),
        new OA\Property(property: 'data', required: ['conflicts'], properties: [
            new OA\Property(property: 'conflicts', type: 'array', items: new OA\Items(ref: '#/components/schemas/MergeConflict')),
        ], type: 'object'),
    ], type: 'object')),
])]
#[OA\Post(path: '/api/custom-tables/{table_uuid}/drafts/{draft_uuid}/merge', operationId: 'mergeTableDraft', description: 'Merge a draft into the current main revision.', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/RevisionRestoreRequest')), tags: ['TableDrafts'], parameters: [
    new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
    new OA\Parameter(name: 'draft_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
], responses: [
    new OA\Response(response: 200, description: 'Table draft merged', content: new OA\JsonContent(type: 'object')),
    new OA\Response(response: 409, description: 'Unresolved conflicts or revision conflict', content: new OA\JsonContent(type: 'object')),
])]
#[OA\Get(path: '/api/custom-tables/{table_uuid}/integrations', operationId: 'indexIntegrations', description: 'List integrations for a table.', tags: ['Integrations'], parameters: [
    new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
], responses: [
    new OA\Response(response: 200, description: 'Integrations retrieved', content: new OA\JsonContent(required: ['status', 'message', 'data'], properties: [
        new OA\Property(property: 'status', type: 'integer', example: 200),
        new OA\Property(property: 'message', type: 'string', example: 'Integrations retrieved.'),
        new OA\Property(property: 'data', required: ['integrations'], properties: [
            new OA\Property(property: 'integrations', type: 'array', items: new OA\Items(ref: '#/components/schemas/ExternalIntegration')),
        ], type: 'object'),
    ], type: 'object')),
])]
#[OA\Post(path: '/api/custom-tables/{table_uuid}/integrations', operationId: 'storeIntegration', description: 'Create an external API or browser automation integration definition.', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/IntegrationInput')), tags: ['Integrations'], parameters: [
    new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
], responses: [
    new OA\Response(response: 201, description: 'Integration created', content: new OA\JsonContent(type: 'object')),
    new OA\Response(response: 409, description: 'Write region conflict', content: new OA\JsonContent(type: 'object')),
])]
#[OA\Put(path: '/api/custom-tables/{table_uuid}/integrations/{integration_uuid}/credential', operationId: 'replaceIntegrationCredential', description: 'Register or replace an integration credential. Secret values are never returned.', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/IntegrationCredentialInput')), tags: ['Integrations'], parameters: [
    new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
    new OA\Parameter(name: 'integration_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
], responses: [
    new OA\Response(response: 200, description: 'Integration credential replaced', content: new OA\JsonContent(type: 'object')),
])]
#[OA\Post(path: '/api/custom-tables/{table_uuid}/integrations/{integration_uuid}/runs', operationId: 'storeIntegrationRun', description: 'Queue a committing manual integration run.', tags: ['Integrations'], parameters: [
    new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
    new OA\Parameter(name: 'integration_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
], responses: [
    new OA\Response(response: 202, description: 'Integration run queued', content: new OA\JsonContent(required: ['status', 'message', 'data'], properties: [
        new OA\Property(property: 'status', type: 'integer', example: 202),
        new OA\Property(property: 'message', type: 'string', example: 'Integration run queued.'),
        new OA\Property(property: 'data', required: ['run'], properties: [
            new OA\Property(property: 'run', ref: '#/components/schemas/IntegrationRun'),
        ], type: 'object'),
    ], type: 'object')),
    new OA\Response(response: 409, description: 'Integration already running', content: new OA\JsonContent(type: 'object')),
])]
#[OA\Get(path: '/api/custom-tables/{table_uuid}/backups', operationId: 'indexTableBackups', description: 'List backups for a table.', tags: ['Backups'], parameters: [
    new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
], responses: [
    new OA\Response(response: 200, description: 'Table backups retrieved', content: new OA\JsonContent(required: ['status', 'message', 'data'], properties: [
        new OA\Property(property: 'status', type: 'integer', example: 200),
        new OA\Property(property: 'message', type: 'string', example: 'Table backups retrieved.'),
        new OA\Property(property: 'data', required: ['backups'], properties: [
            new OA\Property(property: 'backups', type: 'array', items: new OA\Items(ref: '#/components/schemas/TableBackup')),
        ], type: 'object'),
    ], type: 'object')),
])]
#[OA\Post(path: '/api/custom-tables/{table_uuid}/backups', operationId: 'storeTableBackup', description: 'Create or queue a backup from current main table state.', requestBody: new OA\RequestBody(required: false, content: new OA\JsonContent(ref: '#/components/schemas/TableBackupInput')), tags: ['Backups'], parameters: [
    new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
], responses: [
    new OA\Response(response: 201, description: 'Table backup created', content: new OA\JsonContent(type: 'object')),
    new OA\Response(response: 202, description: 'Table backup queued', content: new OA\JsonContent(type: 'object')),
])]
#[OA\Get(path: '/api/custom-tables/{table_uuid}/backups/{backup_uuid}/download', operationId: 'downloadTableBackup', description: 'Download a private backup artifact. Response is a binary artifact, not an envelope.', tags: ['Backups'], parameters: [
    new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
    new OA\Parameter(name: 'backup_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
], responses: [
    new OA\Response(response: 200, description: 'Backup artifact', content: new OA\MediaType(mediaType: 'application/json', schema: new OA\Schema(type: 'string', format: 'binary'))),
    new OA\Response(response: 409, description: 'Backup not ready', content: new OA\JsonContent(type: 'object')),
])]
#[OA\Post(path: '/api/custom-tables/{table_uuid}/backups/{backup_uuid}/restore', operationId: 'restoreTableBackup', description: 'Restore a backup and create a new main revision.', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/RevisionRestoreRequest')), tags: ['Backups'], parameters: [
    new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
    new OA\Parameter(name: 'backup_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
], responses: [
    new OA\Response(response: 200, description: 'Table backup restored', content: new OA\JsonContent(type: 'object')),
    new OA\Response(response: 409, description: 'Revision conflict or backup not ready', content: new OA\JsonContent(type: 'object')),
])]
final class CustomTableOperationsApi {}
