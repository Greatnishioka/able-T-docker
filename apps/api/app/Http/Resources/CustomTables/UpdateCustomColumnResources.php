<?php

namespace App\Http\Resources\CustomTables;

use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Http\Resources\CustomTables\Concerns\MakesCustomTablePayloads;

final class UpdateCustomColumnResources
{
    use MakesCustomTablePayloads;

    /**
     * @return array{message:string,data:array{custom_column:array<string, mixed>}}
     */
    public function makeResponse(string $message, CustomColumnEntity $column): array
    {
        return ['message' => $message, 'data' => ['custom_column' => $this->columnPayload($column)]];
    }
}
