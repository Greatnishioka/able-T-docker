<?php

namespace App\Http\Resources\Auth;

final class LogoutResources
{
    /**
     * logout 系の JSON response payload を返す。
     *
     * @return array{
     *     message: string,
     *     data: array<string, array<string, int|string>>
     * }
     */
    public function makeResponse(string $message): array
    {
        return ['message' => $message,
            'data' => [],
        ];
    }
}
