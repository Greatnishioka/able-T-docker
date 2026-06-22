<?php

namespace App\Http\Requests\Dashboards;

use App\Application\Dashboards\Dto\UpdateWidgetInputDto;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateWidgetRequest extends FormRequest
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
            'widgetUuid' => ['required', 'uuid'],
            'type' => ['sometimes', 'string', 'exists:widget_types,code'],
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'metric' => ['sometimes', 'nullable', 'string', 'exists:widget_metrics,code'],
            'group_by_column_uuid' => ['sometimes', 'nullable', 'uuid'],
            'value_column_uuid' => ['sometimes', 'nullable', 'uuid'],
            'sort_column_uuid' => ['sometimes', 'nullable', 'uuid'],
            'sort_direction' => ['sometimes', 'nullable', 'string', 'in:asc,desc'],
            'limit' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'position' => ['sometimes', 'nullable', 'integer', 'min:0'],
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
        return [
            ...parent::validationData(),
            'dashboardUuid' => $this->route('dashboardUuid'),
            'widgetUuid' => $this->route('widgetUuid'),
        ];
    }

    public function inputData(): UpdateWidgetInputDto
    {
        /** @var array<string, mixed> $data */
        $data = $this->safe()->except(['dashboardUuid', 'widgetUuid']);

        return UpdateWidgetInputDto::fromValidated($data);
    }
}
