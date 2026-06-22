<?php

namespace App\Http\Resources\CustomTables;

use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Http\Resources\CustomTables\Concerns\MakesCustomTablePayloads;

final class IndexCustomColumnsResources
{
    use MakesCustomTablePayloads;

    /**
     * @param  list<CustomColumnEntity>  $columns
     * @return array{message:string,data:array{custom_columns:list<array<string, mixed>>}}
     */
    public function makeResponse(string $message, array $columns): array
    {
        return ['message' => $message, 'data' => ['custom_columns' => array_map(fn (CustomColumnEntity $column): array => $this->columnPayload($column), $columns)]];
    }
}
