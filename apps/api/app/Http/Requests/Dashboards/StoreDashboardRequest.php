<?php

namespace App\Http\Requests\Dashboards;

use App\Application\Dashboards\Dto\CreateDashboardInputDto;
use Illuminate\Foundation\Http\FormRequest;

final class StoreDashboardRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'visibility' => ['sometimes', 'string', 'exists:dashboard_visibilities,code'],
        ];
    }

    public function inputData(): CreateDashboardInputDto
    {
        /** @var array{name:string,description?:string|null,visibility?:string|null} $data */
        $data = $this->validated();

        return CreateDashboardInputDto::fromValidated($data);
    }
}
