<?php

namespace App\Http\Resources\CustomTables;

use App\Domain\CustomTables\Entity\CustomColumnTypeEntity;
use App\Http\Resources\CustomTables\Concerns\MakesCustomTablePayloads;

final class IndexCustomColumnTypesResources
{
    use MakesCustomTablePayloads;

    /**
     * @param  list<CustomColumnTypeEntity>  $types
     * @return array{message:string,data:array{custom_column_types:list<array{code:string,name:string,description:string|null}>}}
     */
    public function makeResponse(string $message, array $types): array
    {
        return ['message' => $message, 'data' => ['custom_column_types' => array_map(fn (CustomColumnTypeEntity $type): array => $this->columnTypePayload($type), $types)]];
    }
}
