<?php

namespace App\Http\Resources\CustomTables;

final class DestroyCustomTableResources
{
    /**
     * @return array{message: string, data: array<string, never>}
     */
    public function makeResponse(string $message): array
    {
        return ['message' => $message, 'data' => []];
    }
}
