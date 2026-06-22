<?php

namespace App\Http\Requests\Dashboards;

use App\Application\Dashboards\Dto\CreateWidgetInputDto;
use Illuminate\Foundation\Http\FormRequest;

final class StoreWidgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'dashboardUuid' => ['required', 'uuid'],
            'source_table_uuid' => ['required', 'uuid'],
            'type' => ['required', 'string', 'exists:widget_types,code'],
            'title' => ['nullable', 'string', 'max:255'],
            'metric' => ['nullable', 'string', 'exists:widget_metrics,code'],
            'group_by_column_uuid' => ['nullable', 'uuid'],
            'value_column_uuid' => ['nullable', 'uuid'],
            'sort_column_uuid' => ['nullable', 'uuid'],
            'sort_direction' => ['nullable', 'string', 'in:asc,desc'],
            'limit' => ['nullable', 'integer', 'min:1'],
            'position' => ['nullable', 'integer', 'min:0'],
            'filters' => ['sometimes', 'array'],
            'filters.*.column_uuid' => ['required_with:filters', 'uuid'],
            'filters.*.operator' => ['required_with:filters', 'string', 'exists:filter_operators,code'],
            'filters.*.value' => ['sometimes', 'nullable'],
            'filters.*.value_to' => ['sometimes', 'nullable'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return [...parent::validationData(), 'dashboardUuid' => $this->route('dashboardUuid')];
    }

    public function inputData(): CreateWidgetInputDto
    {
        /** @var array{source_table_uuid:string,type:string,title?:string|null,metric?:string|null,group_by_column_uuid?:string|null,value_column_uuid?:string|null,sort_column_uuid?:string|null,sort_direction?:string|null,limit?:int|null,position?:int|null,filters?:list<array{column_uuid:string,operator:string,value?:mixed,value_to?:mixed}>} $data */
        $data = $this->safe()->except('dashboardUuid');

        return CreateWidgetInputDto::fromValidated($data);
    }
}
