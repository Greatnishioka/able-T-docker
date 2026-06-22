<?php

namespace Docs\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'able-T API',
)]
#[OA\Server(
    url: '/',
    description: 'Current application host',
)]
#[OA\Get(
    path: '/api/health',
    operationId: 'healthCheck',
    description: 'API health check endpoint placeholder.',
    tags: ['System'],
    responses: [
        new OA\Response(
            response: 200,
            description: 'OK',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'OK'),
                    new OA\Property(
                        property: 'data',
                        required: ['status'],
                        properties: [
                            new OA\Property(property: 'status', type: 'string', example: 'ok'),
                        ],
                        type: 'object',
                    ),
                ],
                type: 'object',
            ),
        ),
    ],
)]
final class OpenApi {}
