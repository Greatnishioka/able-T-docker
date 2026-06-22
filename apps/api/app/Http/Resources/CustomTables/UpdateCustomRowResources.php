<?php

namespace App\Http\Resources\CustomTables;

use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Http\Resources\CustomTables\Concerns\MakesCustomTablePayloads;

final class UpdateCustomRowResources
{
    use MakesCustomTablePayloads;

    /**
     * @return array{message:string,data:array{custom_row:array{row_uuid:string,values:array<string,string|bool|null>,created_at:string|null,updated_at:string|null}}}
     */
    public function makeResponse(string $message, CustomRowEntity $row): array
    {
        return ['message' => $message, 'data' => ['custom_row' => $this->rowPayload($row)]];
    }
}
