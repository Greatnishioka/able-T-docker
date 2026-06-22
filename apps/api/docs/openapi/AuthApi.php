<?php

namespace Docs\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/register',
    operationId: 'register',
    description: 'Register a user, persist the session, and send an email verification notification.',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name', 'email', 'password', 'password_confirmation'],
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 255, minLength: 1, example: 'Example User'),
                new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, minLength: 1, example: 'member@example.com'),
                new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8, example: 'password'),
                new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', minLength: 8, example: 'password'),
            ],
            type: 'object',
        ),
    ),
    tags: ['Auth'],
    responses: [
        new OA\Response(
            response: 201,
            description: 'Registered',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Registration successful. Please verify your email address.'),
                    new OA\Property(
                        property: 'data',
                        required: ['user'],
                        properties: [
                            new OA\Property(
                                property: 'user',
                                required: ['user_uuid', 'name', 'email'],
                                properties: [
                                    new OA\Property(property: 'user_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', example: '019a0367-43e2-73dd-bd68-9cb1d2efea70'),
                                    new OA\Property(property: 'name', type: 'string', example: 'Example User'),
                                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'member@example.com'),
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
            response: 422,
            description: 'Validation error',
            content: new OA\JsonContent(type: 'object'),
        ),
    ],
)]
#[OA\Post(
    path: '/api/login',
    operationId: 'login',
    description: 'Authenticate a user with email and password and persist the session.',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['email', 'password'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email', minLength: 1, example: 'member@example.com'),
                new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 1, example: 'password'),
                new OA\Property(property: 'remember', type: 'boolean', example: false),
            ],
            type: 'object',
        ),
    ),
    tags: ['Auth'],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Authenticated',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Login successful.'),
                    new OA\Property(
                        property: 'data',
                        required: ['user'],
                        properties: [
                            new OA\Property(
                                property: 'user',
                                required: ['user_uuid', 'name', 'email'],
                                properties: [
                                    new OA\Property(property: 'user_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', example: '019a0367-43e2-73dd-bd68-9cb1d2efea70'),
                                    new OA\Property(property: 'name', type: 'string', example: 'Example User'),
                                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'member@example.com'),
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
            response: 422,
            description: 'Validation error',
            content: new OA\JsonContent(type: 'object'),
        ),
    ],
)]
#[OA\Get(
    path: '/api/user',
    operationId: 'currentUser',
    description: 'Return the currently authenticated user from the session.',
    tags: ['Auth'],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Authenticated user',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Current user retrieved.'),
                    new OA\Property(
                        property: 'data',
                        required: ['user'],
                        properties: [
                            new OA\Property(
                                property: 'user',
                                required: ['user_uuid', 'name', 'email'],
                                properties: [
                                    new OA\Property(property: 'user_uuid', type: 'string', format: 'uuid', pattern: '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$', example: '019a0367-43e2-73dd-bd68-9cb1d2efea70'),
                                    new OA\Property(property: 'name', type: 'string', example: 'Example User'),
                                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'member@example.com'),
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
    ],
)]
#[OA\Get(
    path: '/api/email/verify/{id}/{hash}',
    operationId: 'verifyEmail',
    description: 'Verify the authenticated user email address with a signed URL.',
    tags: ['Auth'],
    parameters: [
        new OA\Parameter(
            name: 'id',
            description: 'Internal signed verification identifier.',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'integer'),
        ),
        new OA\Parameter(
            name: 'hash',
            description: 'Signed verification hash.',
            in: 'path',
            required: true,
            schema: new OA\Schema(type: 'string'),
        ),
    ],
    responses: [
        new OA\Response(
            response: 200,
            description: 'Email verified',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Email verified.'),
                    new OA\Property(
                        property: 'data',
                        type: 'array',
                        items: new OA\Items(type: 'string'),
                        example: [],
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
            response: 403,
            description: 'Invalid verification link',
            content: new OA\JsonContent(type: 'object'),
        ),
    ],
)]
#[OA\Post(
    path: '/api/email/verification-notification',
    operationId: 'sendEmailVerificationNotification',
    description: 'Send an email verification notification to the authenticated unverified user.',
    tags: ['Auth'],
    responses: [
        new OA\Response(
            response: 202,
            description: 'Verification link sent',
            content: new OA\JsonContent(
                required: ['message', 'data'],
                properties: [new OA\Property(property: 'message', type: 'string', example: 'Verification link sent.'),
                    new OA\Property(
                        property: 'data',
                        type: 'array',
                        items: new OA\Items(type: 'string'),
                        example: [],
                    ),
                ],
                type: 'object',
            ),
        ),
        new OA\Response(
            response: 204,
            description: 'Already verified',
        ),
        new OA\Response(
            response: 401,
            description: 'Unauthenticated',
            content: new OA\JsonContent(type: 'object'),
        ),
    ],
)]
#[OA\Post(
    path: '/api/logout',
    operationId: 'logout',
    description: 'Invalidate the current authenticated session.',
    tags: ['Auth'],
    responses: [
        new OA\Response(
            response: 204,
            description: 'Logged out',
        ),
        new OA\Response(
            response: 401,
            description: 'Unauthenticated',
            content: new OA\JsonContent(type: 'object'),
        ),
    ],
)]
final class AuthApi {}
