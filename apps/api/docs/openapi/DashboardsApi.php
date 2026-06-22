<?php

namespace Docs\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Get(
    path: '/api/dashboards',
    operationId: 'indexDashboards',
    description: 'List dashboards visible to the authenticated user.',
    tags: ['Dashboards'],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Dashboards retrieved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Dashboards retrieved.'),
                    new OA\Property(
                        property: 'data',
                        required: ['dashboards'],
                        properties: [
                            new OA\Property(property: 'dashboards', type: 'array', items: new OA\Items(ref: '#/components/schemas/DashboardOverview')),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Post(
    path: '/api/dashboards',
    operationId: 'storeDashboard',
    description: 'Create a dashboard. The authenticated user becomes the owner.',
    tags: ['Dashboards'],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/DashboardInput')),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Dashboard created',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Dashboard created.'),
                    new OA\Property(property: 'data', required: ['dashboard'], properties: [
                        new OA\Property(property: 'dashboard', ref: '#/components/schemas/Dashboard'),
                    ], type: 'object'),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Get(
    path: '/api/dashboards/{dashboard_uuid}',
    operationId: 'showDashboard',
    description: 'Show a dashboard the authenticated user can access.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'dashboard_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Dashboard retrieved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Dashboard retrieved.'),
                    new OA\Property(property: 'data', required: ['dashboard'], properties: [
                        new OA\Property(property: 'dashboard', ref: '#/components/schemas/Dashboard'),
                    ], type: 'object'),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Patch(
    path: '/api/dashboards/{dashboard_uuid}',
    operationId: 'updateDashboard',
    description: 'Update a dashboard. Owner role is required.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'dashboard_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/DashboardUpdateInput')),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Dashboard updated',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Dashboard updated.'),
                    new OA\Property(property: 'data', required: ['dashboard'], properties: [
                        new OA\Property(property: 'dashboard', ref: '#/components/schemas/Dashboard'),
                    ], type: 'object'),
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
    path: '/api/dashboards/{dashboard_uuid}',
    operationId: 'destroyDashboard',
    description: 'Delete a dashboard. Owner role is required.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'dashboard_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(response: 204, description: 'Dashboard deleted'),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Get(
    path: '/api/dashboards/{dashboard_uuid}/members',
    operationId: 'indexDashboardMembers',
    description: 'List dashboard members. Owner role is required.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'dashboard_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Dashboard members retrieved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Dashboard members retrieved.'),
                    new OA\Property(property: 'data', required: ['dashboard_members'], properties: [
                        new OA\Property(property: 'dashboard_members', type: 'array', items: new OA\Items(ref: '#/components/schemas/DashboardMember')),
                    ], type: 'object'),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Post(
    path: '/api/dashboards/{dashboard_uuid}/members',
    operationId: 'storeDashboardMember',
    description: 'Share a dashboard with a user or assign a member role. Owner role is required.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'dashboard_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/DashboardMemberInput')),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Dashboard member saved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Dashboard member saved.'),
                    new OA\Property(property: 'data', required: ['dashboard_member'], properties: [
                        new OA\Property(property: 'dashboard_member', ref: '#/components/schemas/DashboardMember'),
                    ], type: 'object'),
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
    path: '/api/dashboards/{dashboard_uuid}/members',
    operationId: 'updateDashboardMember',
    description: 'Update a dashboard member role or transfer owner role. Owner role is required.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'dashboard_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/DashboardMemberInput')),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Dashboard member saved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Dashboard member saved.'),
                    new OA\Property(property: 'data', required: ['dashboard_member'], properties: [
                        new OA\Property(property: 'dashboard_member', ref: '#/components/schemas/DashboardMember'),
                    ], type: 'object'),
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
    path: '/api/dashboards/{dashboard_uuid}/members/{user_uuid}',
    operationId: 'destroyDashboardMember',
    description: 'Remove a dashboard member. Owner role is required.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'dashboard_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
        new OA\Parameter(name: 'user_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(response: 204, description: 'Dashboard member removed'),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Get(
    path: '/api/public/dashboards/{share_token}',
    operationId: 'showPublicDashboard',
    description: 'Show a public (unlisted/public) dashboard by its share token. No authentication required.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'share_token', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Dashboard retrieved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Dashboard retrieved.'),
                    new OA\Property(property: 'data', required: ['dashboard'], properties: [
                        new OA\Property(property: 'dashboard', ref: '#/components/schemas/Dashboard'),
                    ], type: 'object'),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Get(
    path: '/api/public/dashboards/{share_token}/data',
    operationId: 'showPublicDashboardData',
    description: 'Compute and return live widget results for a public dashboard. No authentication required.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'share_token', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Dashboard data computed',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Dashboard data computed.'),
                    new OA\Property(property: 'data', required: ['widgets'], properties: [
                        new OA\Property(property: 'widgets', type: 'array', items: new OA\Items(ref: '#/components/schemas/WidgetResult')),
                    ], type: 'object'),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Get(
    path: '/api/dashboards/{dashboard_uuid}/data',
    operationId: 'showDashboardData',
    description: 'Compute and return live widget results for a dashboard, using the owner data access.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'dashboard_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Dashboard data computed',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Dashboard data computed.'),
                    new OA\Property(property: 'data', required: ['widgets'], properties: [
                        new OA\Property(property: 'widgets', type: 'array', items: new OA\Items(ref: '#/components/schemas/WidgetResult')),
                    ], type: 'object'),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Get(
    path: '/api/dashboards/{dashboard_uuid}/widgets',
    operationId: 'indexWidgets',
    description: 'List widgets of a dashboard the authenticated user can access.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'dashboard_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Widgets retrieved',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Widgets retrieved.'),
                    new OA\Property(property: 'data', required: ['widgets'], properties: [
                        new OA\Property(property: 'widgets', type: 'array', items: new OA\Items(ref: '#/components/schemas/Widget')),
                    ], type: 'object'),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
#[OA\Post(
    path: '/api/dashboards/{dashboard_uuid}/widgets',
    operationId: 'storeWidget',
    description: 'Create a widget. Owner or editor role is required.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'dashboard_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/WidgetInput')),
    responses: [
        new OA\Response(
            response: 201,
            description: 'Widget created',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Widget created.'),
                    new OA\Property(property: 'data', required: ['widget'], properties: [
                        new OA\Property(property: 'widget', ref: '#/components/schemas/Widget'),
                    ], type: 'object'),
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
    path: '/api/dashboards/{dashboard_uuid}/widgets/{widget_uuid}',
    operationId: 'updateWidget',
    description: 'Update a widget. Owner or editor role is required.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'dashboard_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
        new OA\Parameter(name: 'widget_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/WidgetUpdateInput')),
    responses: [
        new OA\Response(
            response: 200,
            description: 'Widget updated',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Widget updated.'),
                    new OA\Property(property: 'data', required: ['widget'], properties: [
                        new OA\Property(property: 'widget', ref: '#/components/schemas/Widget'),
                    ], type: 'object'),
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
    path: '/api/dashboards/{dashboard_uuid}/widgets/{widget_uuid}',
    operationId: 'destroyWidget',
    description: 'Delete a widget. Owner or editor role is required.',
    tags: ['Dashboards'],
    parameters: [
        new OA\Parameter(name: 'dashboard_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
        new OA\Parameter(name: 'widget_uuid', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$')),
    ],
    responses: [
        new OA\Response(response: 204, description: 'Widget deleted'),
        new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(type: 'object')),
        new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(type: 'object')),
    ],
)]
final class DashboardsApi {}
