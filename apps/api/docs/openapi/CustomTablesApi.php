<?php

namespace Docs\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/api/custom-column-types',
    operationId: 'indexCustomColumnTypes',
    description: 'List supported custom column types (master data).',
    tags: ['CustomTables'],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom column types retrieved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom column types retrieved.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_column_types'],
                        properties: [
                            new OA\Property(
                                property: 'custom_column_types',
                                type: 'array',
                                items: new OA\Items(
                                    required: ['code', 'name', 'description'],
                                    properties: [
                                        new OA\Property(property: 'code', type: 'string', example: 'text'),
                                        new OA\Property(property: 'name', type: 'string', example: 'Text'),
                                        new OA\Property(property: 'description', type: 'string', nullable: true),
                                    ],
                                    type: 'object',
                                ),
                            ),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(
            response: 401,
            description: 'Unauthenticated',
            content: new OA\JsonContent(type: 'object'),
        ),
    ],
)]
#[OA\Get(
    path: '/api/custom-tables',
    operationId: 'indexCustomTables',
    description: 'List custom tables visible to the authenticated user.',
    tags: ['CustomTables'],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom tables retrieved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom tables retrieved.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_tables'],
                        properties: [
                            new OA\Property(
                                property: 'custom_tables',
                                type: 'array',
                                items: new OA\Items(ref: '#/components/schemas/CustomTableOverview'),
                            ),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(
            response: 401,
            description: 'Unauthenticated',
            content: new OA\JsonContent(type: 'object'),
        ),
    ],
)]
#[OA\Post(
    path: '/api/custom-tables',
    operationId: 'storeCustomTable',
    description: 'Create a new custom table owned by the authenticated user.',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name'],
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 255, minLength: 1, pattern: '.*\S.*', example: 'Tasks'),
                new OA\Property(property: 'description', type: 'string', nullable: true),
            ],
            type: 'object',
            additionalProperties: false,
        ),
    ),
    tags: ['CustomTables'],
    responses: [
        new OA\Response(
            response: 201,
            description: 'Custom table created',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom table created.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_table'],
                        properties: [
                            new OA\Property(property: 'custom_table', ref: '#/components/schemas/CustomTable'),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(
            response: 401,
            description: 'Unauthenticated',
            content: new OA\JsonContent(type: 'object'),
        ),
        new OA\Response(
            response: 422,
            description: 'Validation error',
            content: new OA\JsonContent(type: 'object'),
        ),
    ],
)]
#[OA\Get(
    path: '/api/custom-tables/{table_uuid}',
    operationId: 'showCustomTable',
    description: 'Retrieve a single custom table by UUID.',
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom table retrieved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom table retrieved.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_table'],
                        properties: [
                            new OA\Property(property: 'custom_table', ref: '#/components/schemas/CustomTable'),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Patch(
    path: '/api/custom-tables/{table_uuid}',
    operationId: 'updateCustomTable',
    description: 'Update name or description of a custom table.',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 255, minLength: 1, pattern: '.*\S.*', example: 'Renamed'),
                new OA\Property(property: 'description', type: 'string', nullable: true),
            ],
            type: 'object',
            additionalProperties: false,
        ),
    ),
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom table updated',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom table updated.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_table'],
                        properties: [
                            new OA\Property(property: 'custom_table', ref: '#/components/schemas/CustomTable'),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Delete(
    path: '/api/custom-tables/{table_uuid}',
    operationId: 'destroyCustomTable',
    description: 'Delete a custom table and all its columns / rows.',
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(response: 204, description: 'Custom table deleted'),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Get(
    path: '/api/custom-tables/{table_uuid}/columns',
    operationId: 'indexCustomColumns',
    description: 'List columns of a custom table.',
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom columns retrieved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom columns retrieved.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_columns'],
                        properties: [
                            new OA\Property(
                                property: 'custom_columns',
                                type: 'array',
                                items: new OA\Items(ref: '#/components/schemas/CustomColumn'),
                            ),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Post(
    path: '/api/custom-tables/{table_uuid}/columns',
    operationId: 'storeCustomColumn',
    description: 'Create a new column on a custom table.',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name', 'type'],
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 255, minLength: 1, pattern: '.*\S.*', example: 'Title'),
                new OA\Property(property: 'type', type: 'string', enum: ['text', 'number', 'boolean', 'date', 'select'], example: 'text'),
                new OA\Property(property: 'default_value', type: 'string', nullable: true),
                new OA\Property(property: 'sort_order', type: 'integer', maximum: 2147483647, minimum: 0, example: 0),
                new OA\Property(property: 'is_required', type: 'boolean', example: false),
                new OA\Property(
                    property: 'options',
                    type: 'array',
                    nullable: true,
                    items: new OA\Items(
                        required: ['label', 'value'],
                        properties: [
                            new OA\Property(property: 'label', type: 'string', maxLength: 255, minLength: 1, pattern: '.*\S.*'),
                            new OA\Property(property: 'value', type: 'string', maxLength: 255, minLength: 1, pattern: '.*\S.*'),
                            new OA\Property(property: 'sort_order', type: 'integer', maximum: 2147483647, minimum: 0, nullable: true),
                        ],
                        type: 'object',
                        additionalProperties: false,
                    ),
                ),
                new OA\Property(
                    property: 'constraints',
                    type: 'array',
                    nullable: true,
                    items: new OA\Items(ref: '#/components/schemas/CustomColumnConstraintInput'),
                ),
            ],
            type: 'object',
            additionalProperties: false,
        ),
    ),
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 201,
            description: 'Custom column created',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom column created.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_column'],
                        properties: [
                            new OA\Property(property: 'custom_column', ref: '#/components/schemas/CustomColumn'),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Get(
    path: '/api/custom-tables/{table_uuid}/columns/{column_uuid}',
    operationId: 'showCustomColumn',
    description: 'Retrieve a single custom column by UUID.',
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
        new OA\Parameter(name: 'column_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom column retrieved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom column retrieved.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_column'],
                        properties: [
                            new OA\Property(property: 'custom_column', ref: '#/components/schemas/CustomColumn'),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Patch(
    path: '/api/custom-tables/{table_uuid}/columns/{column_uuid}',
    operationId: 'updateCustomColumn',
    description: 'Update attributes of an existing custom column.',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 255, minLength: 1, pattern: '.*\S.*'),
                new OA\Property(property: 'type', type: 'string', enum: ['text', 'number', 'boolean', 'date', 'select']),
                new OA\Property(property: 'default_value', type: 'string', nullable: true),
                new OA\Property(property: 'sort_order', type: 'integer', maximum: 2147483647, minimum: 0),
                new OA\Property(property: 'is_required', type: 'boolean'),
                new OA\Property(
                    property: 'options',
                    type: 'array',
                    items: new OA\Items(
                        required: ['label', 'value'],
                        properties: [
                            new OA\Property(property: 'label', type: 'string', maxLength: 255, minLength: 1, pattern: '.*\S.*'),
                            new OA\Property(property: 'value', type: 'string', maxLength: 255, minLength: 1, pattern: '.*\S.*'),
                            new OA\Property(property: 'sort_order', type: 'integer', maximum: 2147483647, minimum: 0, nullable: true),
                        ],
                        type: 'object',
                        additionalProperties: false,
                    ),
                ),
                new OA\Property(
                    property: 'constraints',
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/CustomColumnConstraintInput'),
                ),
            ],
            type: 'object',
            additionalProperties: false,
        ),
    ),
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
        new OA\Parameter(name: 'column_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom column updated',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom column updated.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_column'],
                        properties: [
                            new OA\Property(property: 'custom_column', ref: '#/components/schemas/CustomColumn'),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Delete(
    path: '/api/custom-tables/{table_uuid}/columns/{column_uuid}',
    operationId: 'destroyCustomColumn',
    description: 'Delete a custom column.',
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
        new OA\Parameter(name: 'column_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(response: 204, description: 'Custom column deleted'),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Get(
    path: '/api/custom-tables/{table_uuid}/rows',
    operationId: 'indexCustomRows',
    description: 'List rows of a custom table.',
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom rows retrieved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom rows retrieved.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_rows'],
                        properties: [
                            new OA\Property(
                                property: 'custom_rows',
                                type: 'array',
                                items: new OA\Items(ref: '#/components/schemas/CustomRow'),
                            ),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Post(
    path: '/api/custom-tables/{table_uuid}/rows',
    operationId: 'storeCustomRow',
    description: 'Create a new row on a custom table.',
    requestBody: new OA\RequestBody(
        required: false,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: 'values',
                    type: 'object',
                    minProperties: 1,
                    additionalProperties: new OA\AdditionalProperties(
                        anyOf: [
                            new OA\Schema(type: 'string', nullable: true),
                            new OA\Schema(type: 'boolean', nullable: true),
                        ],
                    ),
                ),
            ],
            type: 'object',
            additionalProperties: false,
        ),
    ),
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 201,
            description: 'Custom row created',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom row created.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_row'],
                        properties: [
                            new OA\Property(property: 'custom_row', ref: '#/components/schemas/CustomRow'),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Get(
    path: '/api/custom-tables/{table_uuid}/rows/{row_uuid}',
    operationId: 'showCustomRow',
    description: 'Retrieve a single custom row by UUID.',
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
        new OA\Parameter(name: 'row_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom row retrieved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom row retrieved.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_row'],
                        properties: [
                            new OA\Property(property: 'custom_row', ref: '#/components/schemas/CustomRow'),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Patch(
    path: '/api/custom-tables/{table_uuid}/rows/{row_uuid}',
    operationId: 'updateCustomRow',
    description: 'Update values of a custom row.',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['values'],
            properties: [
                new OA\Property(
                    property: 'values',
                    type: 'object',
                    minProperties: 1,
                    additionalProperties: new OA\AdditionalProperties(
                        anyOf: [
                            new OA\Schema(type: 'string', nullable: true),
                            new OA\Schema(type: 'boolean', nullable: true),
                        ],
                    ),
                ),
            ],
            type: 'object',
            additionalProperties: false,
        ),
    ),
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
        new OA\Parameter(name: 'row_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom row updated',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom row updated.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_row'],
                        properties: [
                            new OA\Property(property: 'custom_row', ref: '#/components/schemas/CustomRow'),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Delete(
    path: '/api/custom-tables/{table_uuid}/rows/{row_uuid}',
    operationId: 'destroyCustomRow',
    description: 'Delete a custom row.',
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
        new OA\Parameter(name: 'row_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(response: 204, description: 'Custom row deleted'),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Patch(
    path: '/api/custom-tables/{table_uuid}/rows/{row_uuid}/cells/{column_uuid}',
    operationId: 'updateCustomCell',
    description: 'Update a single cell value on a custom row.',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['value'],
            properties: [
                new OA\Property(
                    property: 'value',
                    oneOf: [
                        new OA\Schema(type: 'string', nullable: true),
                        new OA\Schema(type: 'number', nullable: true),
                        new OA\Schema(type: 'boolean', nullable: true),
                    ],
                ),
            ],
            type: 'object',
            additionalProperties: false,
        ),
    ),
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
        new OA\Parameter(name: 'row_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
        new OA\Parameter(name: 'column_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(response: 204, description: 'Custom cell updated'),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Post(
    path: '/api/custom-tables/{table_uuid}/rows/search',
    operationId: 'searchCustomRows',
    description: 'Search custom rows with typed filters, column sort, and pagination.',
    requestBody: new OA\RequestBody(
        required: false,
        content: new OA\JsonContent(type: 'object'),
    ),
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(
            name: 'table_uuid',
            description: 'Custom table UUID.',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$'),
        ),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom rows searched',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Custom rows searched.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_rows', 'pagination'],
                        properties: [
                            new OA\Property(
                                property: 'custom_rows',
                                type: 'array',
                                items: new OA\Items(ref: '#/components/schemas/CustomRow'),
                            ),
                            new OA\Property(
                                property: 'pagination',
                                required: ['current_page', 'per_page', 'total', 'last_page'],
                                properties: [
                                    new OA\Property(property: 'current_page', type: 'integer', example: 1),
                                    new OA\Property(property: 'per_page', type: 'integer', example: 50),
                                    new OA\Property(property: 'total', type: 'integer', example: 1),
                                    new OA\Property(property: 'last_page', type: 'integer', example: 1),
                                ],
                                type: 'object',
                            ),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(
            response: 401,
            description: 'Unauthenticated',
            content: new OA\JsonContent(type: 'object'),
        ),
        new OA\Response(
            response: 404,
            description: 'Not found',
            content: new OA\JsonContent(type: 'object'),
        ),
        new OA\Response(
            response: 422,
            description: 'Validation error',
            content: new OA\JsonContent(type: 'object'),
        ),
    ],
)]
#[OA\Get(
    path: '/api/custom-tables/{table_uuid}/members',
    operationId: 'indexCustomTableMembers',
    description: 'List custom table members. Owner role is required.',
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom table members retrieved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom table members retrieved.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_table_members'],
                        properties: [
                            new OA\Property(
                                property: 'custom_table_members',
                                type: 'array',
                                items: new OA\Items(ref: '#/components/schemas/CustomTableMember'),
                            ),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Post(
    path: '/api/custom-tables/{table_uuid}/members',
    operationId: 'storeCustomTableMember',
    description: 'Share a custom table with a user or assign a member role. Owner role is required.',
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CustomTableMemberInput')),
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom table member saved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom table member saved.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_table_member'],
                        properties: [
                            new OA\Property(property: 'custom_table_member', ref: '#/components/schemas/CustomTableMember'),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Patch(
    path: '/api/custom-tables/{table_uuid}/members',
    operationId: 'updateCustomTableMember',
    description: 'Update a custom table member role or transfer owner role. Owner role is required.',
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CustomTableMemberInput')),
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Custom table member saved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Custom table member saved.'),
                    new OA\Property(
                        property: 'data',
                        required: ['custom_table_member'],
                        properties: [
                            new OA\Property(property: 'custom_table_member', ref: '#/components/schemas/CustomTableMember'),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Delete(
    path: '/api/custom-tables/{table_uuid}/members/{user_uuid}',
    operationId: 'destroyCustomTableMember',
    description: 'Remove a custom table member. Owner role is required.',
    tags: ['CustomTables'],
    parameters: [
        new OA\Parameter(name: 'table_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
        new OA\Parameter(name: 'user_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(response: 204, description: 'Custom table member removed'),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(type: 'object')),
    ],
)]
final class CustomTablesApi {}
