<?php

namespace App\Http\Resources;

final class HealthResources
{
    /**
     * Health check response payload を生成する。
     *
     * @return array{message: string, data: array{status: string}}
     */
    public function makeResponse(string $message): array
    {
        return ['message' => $message, 'data' => ['status' => 'ok']];
    }
}
