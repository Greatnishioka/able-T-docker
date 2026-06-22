<?php

namespace App\Http\Requests\Dashboards;

use App\Application\Dashboards\Dto\UpdateDashboardInputDto;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateDashboardRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'visibility' => ['sometimes', 'string', 'exists:dashboard_visibilities,code'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return [...parent::validationData(), 'dashboardUuid' => $this->route('dashboardUuid')];
    }

    public function inputData(): UpdateDashboardInputDto
    {
        /** @var array{name?:string,description?:string|null,visibility?:string} $data */
        $data = $this->safe()->except('dashboardUuid');

        return UpdateDashboardInputDto::fromValidated($data);
    }
}
