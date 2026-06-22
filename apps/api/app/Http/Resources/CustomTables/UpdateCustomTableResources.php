<?php

namespace App\Http\Resources\CustomTables;

use App\Domain\CustomTables\Entity\CustomTableEntity;
use App\Http\Resources\CustomTables\Concerns\MakesCustomTablePayloads;

final class UpdateCustomTableResources
{
    use MakesCustomTablePayloads;

    /**
     * @return array{message:string,data:array{custom_table:array{table_uuid:string,name:string|null,description:string|null,created_at:string|null,updated_at:string|null}}}
     */
    public function makeResponse(string $message, CustomTableEntity $table): array
    {
        return ['message' => $message, 'data' => ['custom_table' => $this->tablePayload($table)]];
    }
}
