<?php

namespace App\Http\Requests\Dashboards;

use App\Application\Dashboards\Dto\UpsertDashboardMemberInputDto;
use Illuminate\Foundation\Http\FormRequest;

final class UpsertDashboardMemberRequest extends FormRequest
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
            'user_uuid' => ['required', 'uuid', 'exists:users,user_uuid'],
            'role' => ['required', 'string', 'in:owner,editor,viewer'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return [...parent::validationData(), 'dashboardUuid' => $this->route('dashboardUuid')];
    }

    public function inputData(): UpsertDashboardMemberInputDto
    {
        /** @var array{user_uuid:string,role:string} $data */
        $data = $this->validated();

        return UpsertDashboardMemberInputDto::fromValidated($data);
    }
}
