<?php

namespace App\Http\Resources\CustomTables;

use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Http\Resources\CustomTables\Concerns\MakesCustomTablePayloads;

final class IndexCustomRowsResources
{
    use MakesCustomTablePayloads;

    /**
     * @param  list<CustomRowEntity>  $rows
     * @return array{message:string,data:array{custom_rows:list<array{row_uuid:string,values:array<string,string|bool|null>,created_at:string|null,updated_at:string|null}>}}
     */
    public function makeResponse(string $message, array $rows): array
    {
        return ['message' => $message, 'data' => ['custom_rows' => array_map(fn (CustomRowEntity $row): array => $this->rowPayload($row), $rows)]];
    }
}
