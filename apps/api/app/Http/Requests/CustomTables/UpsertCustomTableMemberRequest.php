<?php

namespace App\Http\Requests\CustomTables;

use App\Application\CustomTables\Dto\UpsertCustomTableMemberInputDto;
use Illuminate\Foundation\Http\FormRequest;

final class UpsertCustomTableMemberRequest extends FormRequest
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
            'tableUuid' => ['required', 'uuid'],
            'user_uuid' => ['required', 'uuid', 'exists:users,user_uuid'],
            'role' => ['required', 'string', 'in:owner,editor,viewer'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return [...parent::validationData(), 'tableUuid' => $this->route('tableUuid')];
    }

    public function inputData(): UpsertCustomTableMemberInputDto
    {
        /** @var array{user_uuid:string,role:string} $data */
        $data = $this->validated();

        return UpsertCustomTableMemberInputDto::fromValidated($data);
    }
}
