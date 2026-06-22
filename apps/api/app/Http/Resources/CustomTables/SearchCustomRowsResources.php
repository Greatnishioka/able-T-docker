<?php

namespace App\Http\Resources\CustomTables;

use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Domain\CustomTables\Entity\CustomRowSearchResultEntity;
use App\Http\Resources\CustomTables\Concerns\MakesCustomTablePayloads;

final class SearchCustomRowsResources
{
    use MakesCustomTablePayloads;

    /**
     * row search response payload を生成する。
     *
     * @return array{message:string,data:array{custom_rows:list<array{row_uuid:string,values:array<string,string|bool|null>,created_at:string|null,updated_at:string|null}>,pagination:array{current_page:int,per_page:int,total:int,last_page:int}}}
     */
    public function makeResponse(string $message, CustomRowSearchResultEntity $result): array
    {
        return ['message' => $message,
            'data' => [
                'custom_rows' => array_map(fn (CustomRowEntity $row): array => $this->rowPayload($row), $result->rows),
                'pagination' => [
                    'current_page' => $result->pagination->currentPage,
                    'per_page' => $result->pagination->perPage,
                    'total' => $result->pagination->total,
                    'last_page' => $result->pagination->lastPage,
                ],
            ],
        ];
    }
}
