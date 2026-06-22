<?php

namespace App\Http\Requests\Dashboards;

use Illuminate\Foundation\Http\FormRequest;

final class DestroyWidgetRequest extends FormRequest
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
}
