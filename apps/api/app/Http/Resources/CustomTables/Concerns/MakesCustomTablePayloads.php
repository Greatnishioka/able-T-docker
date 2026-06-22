<?php

namespace App\Http\Resources\CustomTables\Concerns;

use App\Domain\CustomTables\Entity\CustomColumnConstraintEntity;
use App\Domain\CustomTables\Entity\CustomColumnEntity;
use App\Domain\CustomTables\Entity\CustomColumnOptionEntity;
use App\Domain\CustomTables\Entity\CustomColumnTypeEntity;
use App\Domain\CustomTables\Entity\CustomRowEntity;
use App\Domain\CustomTables\Entity\CustomTableEntity;

trait MakesCustomTablePayloads
{
    /**
     * @return array{table_uuid:string,name:string|null,description:string|null,created_at:string|null,updated_at:string|null}
     */
    private function tablePayload(CustomTableEntity $table): array
    {
        return [
            'table_uuid' => $table->tableUuid->getValue(),
            'name' => $table->name,
            'description' => $table->description,
            'created_at' => $table->createdAt,
            'updated_at' => $table->updatedAt,
        ];
    }

    /**
     * @return array{column_uuid:string,name:string|null,type:string|null,default_value:string|null,sort_order:int,is_required:bool,options:list<array{option_uuid:string,label:string,value:string,sort_order:int}>,constraints:list<array{constraint_uuid:string,code:string,parameters:array<string,mixed>|null}>,created_at:string|null,updated_at:string|null}
     */
    private function columnPayload(CustomColumnEntity $column): array
    {
        return [
            'column_uuid' => $column->columnUuid->getValue(),
            'name' => $column->name,
            'type' => $column->type?->getValue(),
            'default_value' => $column->defaultValue,
            'sort_order' => $column->sortOrder,
            'is_required' => $column->isRequired,
            'options' => array_map(fn (CustomColumnOptionEntity $option): array => $this->optionPayload($option), $column->options),
            'constraints' => array_map(fn (CustomColumnConstraintEntity $constraint): array => $this->constraintPayload($constraint), $column->constraints),
            'created_at' => $column->createdAt,
            'updated_at' => $column->updatedAt,
        ];
    }

    /**
     * @return array{constraint_uuid:string,code:string,parameters:array<string,mixed>|null}
     */
    private function constraintPayload(CustomColumnConstraintEntity $constraint): array
    {
        return [
            'constraint_uuid' => $constraint->constraintUuid->getValue(),
            'code' => $constraint->code,
            'parameters' => $constraint->parameters,
        ];
    }

    /**
     * @return array{option_uuid:string,label:string,value:string,sort_order:int}
     */
    private function optionPayload(CustomColumnOptionEntity $option): array
    {
        return [
            'option_uuid' => $option->optionUuid->getValue(),
            'label' => $option->label,
            'value' => $option->value,
            'sort_order' => $option->sortOrder,
        ];
    }

    /**
     * @return array{row_uuid:string,values:array<string,string|bool|null>,created_at:string|null,updated_at:string|null}
     */
    private function rowPayload(CustomRowEntity $row): array
    {
        return [
            'row_uuid' => $row->rowUuid->getValue(),
            'values' => $row->values->toArray(),
            'created_at' => $row->createdAt,
            'updated_at' => $row->updatedAt,
        ];
    }

    /**
     * @return array{code:string,name:string,description:string|null}
     */
    private function columnTypePayload(CustomColumnTypeEntity $type): array
    {
        return [
            'code' => $type->code->getValue(),
            'name' => $type->name,
            'description' => $type->description,
        ];
    }
}
