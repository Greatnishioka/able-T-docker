<?php

namespace App\Http\Resources\CustomTables;

use App\Domain\CustomTables\Entity\CustomTableOverviewEntity;

final class IndexCustomTablesResources
{
    /**
     * @param  list<CustomTableOverviewEntity>  $tables
     * @return array{message:string,data:array{custom_tables:list<array{table_uuid:string,name:string|null,description:string|null,role:string,owner:array{user_uuid:string,name:string|null,email:string|null}|null,member_count:int,column_count:int,row_count:int,created_at:string|null,updated_at:string|null}>}}
     */
    public function makeResponse(string $message, array $tables): array
    {
        return ['message' => $message, 'data' => ['custom_tables' => array_map(fn (CustomTableOverviewEntity $table): array => $this->overviewPayload($table), $tables)]];
    }

    /**
     * @return array{table_uuid:string,name:string|null,description:string|null,role:string,owner:array{user_uuid:string,name:string|null,email:string|null}|null,member_count:int,column_count:int,row_count:int,created_at:string|null,updated_at:string|null}
     */
    private function overviewPayload(CustomTableOverviewEntity $table): array
    {
        return [
            'table_uuid' => $table->tableUuid->getValue(),
            'name' => $table->name,
            'description' => $table->description,
            'role' => $table->role->getValue(),
            'owner' => $table->owner === null ? null : [
                'user_uuid' => $table->owner->userUuid->getValue(),
                'name' => $table->owner->name,
                'email' => $table->owner->email,
            ],
            'member_count' => $table->memberCount,
            'column_count' => $table->columnCount,
            'row_count' => $table->rowCount,
            'created_at' => $table->createdAt,
            'updated_at' => $table->updatedAt,
        ];
    }
}
